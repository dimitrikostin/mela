<?php

namespace App\Services;

use App\Models\ExecutorPayment;
use App\Models\Payment;
use App\Models\PublicationCredit;
use App\Models\Vacancy;
use App\Models\Plan;
use App\Models\PriorityCredit;
use App\Models\Refund;
use App\Models\VacancyBoost;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    public const PERIODS = [
        'week' => 'Эта неделя',
        'month' => 'Этот месяц',
        '30d' => 'Последние 30 дней',
        'year' => 'Этот год',
        'all' => 'Всё время',
        'custom' => 'Свои даты',
    ];

    public function periodStart(string $period): ?Carbon
    {
        return match ($period) {
            'week' => now()->startOfWeek(),
            'month' => now()->startOfMonth(),
            '30d' => now()->subDays(30),
            'year' => now()->startOfYear(),
            default => null,
        };
    }

    /**
     * Сколько дней деньги по платежу «в ожидании»: разовые пакеты вакансий — срок размещения, подписки — месяц.
     * Дни приоритета и годовые подписки признаются по мере оказания услуги (см. pendingBoosts и pendingSubscriptions).
     */
    public static function holdDays(string $purpose): int
    {
        $cfg = (array) config('slonj.hold_days', []);

        return (int) ($cfg[$purpose] ?? 21);
    }

    /** База налога по видам услуг и типам плательщика, заполняется в recognizedByPurpose(): [услуга => ['ind' => копейки, 'ent' => копейки]]. */
    private array $taxBase = [];

    /** Полная цена одной вакансии (тариф «1 вакансия»): от неё считается возврат за пакет, из которого часть уже использована. */
    public function singlePrice(): int
    {
        return (int) (Plan::where('is_active', true)->where('type', '!=', 'subscription')->where('vacancies_limit', 1)->orderBy('sort')->value('price_kopecks') ?: 69000);
    }

    /**
     * Во сколько оценивается использованное число вакансий пакета при возврате: самые крупные пакеты по цене пакета
     * (5 использовано — цена пакета на 5), остаток — по полной цене одной вакансии (4 использовано — 4 × полная цена).
     *
     * @return array{amount:int, parts:string[]}
     */
    public function usedValue(int $used): array
    {
        $single = $this->singlePrice();
        $packs = Plan::where('is_active', true)->where('type', '!=', 'subscription')->where('vacancies_limit', '>', 1)
            ->orderByDesc('vacancies_limit')->get(['vacancies_limit', 'price_kopecks']);
        $amount = 0;
        $parts = [];

        foreach ($packs as $pack) {
            $n = (int) $pack->vacancies_limit;
            if ($n > 0 && $used >= $n) {
                $times = intdiv($used, $n);
                $amount += $times * (int) $pack->price_kopecks;
                $parts[] = ($times > 1 ? "{$times} × " : '')."пакет на {$n} — ".\App\Support\Money::format((int) $pack->price_kopecks);
                $used -= $times * $n;
            }
        }

        if ($used > 0) {
            $amount += $used * $single;
            $parts[] = "{$used} × ".\App\Support\Money::format($single).' (полная цена одной вакансии)';
        }

        return ['amount' => $amount, 'parts' => $parts];
    }

    /** Тип плательщика для налога по компаниям: самозанятый (физлицо) — 'ind' (4%), ИП и организации — 'ent' (6%). */
    private function companyCats($companyIds): array
    {
        return \App\Models\Company::whereIn('id', collect($companyIds)->filter()->unique())
            ->with('type:id,code')->get(['id', 'company_type_id'])
            ->mapWithKeys(fn ($c) => [$c->id => $c->type?->code === 'selfemployed' ? 'ind' : 'ent'])->all();
    }

    /** Ставки налога на профессиональный доход, %: с физлиц и с юрлиц/ИП. */
    public static function taxRates(): array
    {
        return ['ind' => (float) config('slonj.tax.individual', 4), 'ent' => (float) config('slonj.tax.entity', 6)];
    }

    /** @return array{gross:int, refunded:int, net:int, pending:int, available:int, count:int, byPurpose:array<string, array<string,int>>} */
    public function totals(?Carbon $from = null, ?Carbon $to = null, ?string $companyId = null): array
    {
        $paid = Payment::whereIn('status', ['paid', 'partially_refunded', 'refunded'])
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($from, fn ($q) => $q->where('paid_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('paid_at', '<=', $to));

        $gross = (int) (clone $paid)->sum('amount_kopecks');
        $count = (clone $paid)->count();

        $refunds = Refund::query()
            ->when($companyId, fn ($q) => $q->whereIn('refunds.payment_id', Payment::where('company_id', $companyId)->select('id')))
            ->when($from, fn ($q) => $q->where('refunds.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('refunds.created_at', '<=', $to));
        $refunded = (int) (clone $refunds)->sum('amount_kopecks');

        // Налог начисляется в момент покупки: база — оплаты выбранного периода за вычетом возвращённого по ним
        $buyBase = [];
        $buyRows = (clone $paid)->get(['company_id', 'purpose', 'amount_kopecks', 'refunded_kopecks', 'status']);
        $buyCats = $this->companyCats($buyRows->pluck('company_id'));
        foreach ($buyRows as $r) {
            $left = $r->status === 'refunded' ? 0 : max(0, (int) $r->amount_kopecks - (int) $r->refunded_kopecks);
            $c = $buyCats[$r->company_id] ?? 'ent';
            $buyBase[$r->purpose][$c] = ($buyBase[$r->purpose][$c] ?? 0) + $left;
        }

        $by = [];

        foreach ((clone $paid)->selectRaw('purpose, sum(amount_kopecks) as s')->groupBy('purpose')->pluck('s', 'purpose') as $purpose => $sum) {
            $by[$purpose] = ['gross' => (int) $sum, 'refunded' => 0, 'net' => (int) $sum, 'pending' => 0];
        }

        $refByPurpose = (clone $refunds)->join('payments', 'payments.id', '=', 'refunds.payment_id')
            ->selectRaw('payments.purpose as purpose, sum(refunds.amount_kopecks) as s')
            ->groupBy('payments.purpose')->pluck('s', 'purpose');

        foreach ($refByPurpose as $purpose => $sum) {
            $by[$purpose] ??= ['gross' => 0, 'refunded' => 0, 'net' => 0, 'pending' => 0];
            $by[$purpose]['refunded'] = (int) $sum;
            $by[$purpose]['net'] = $by[$purpose]['gross'] - (int) $sum;
        }

        // Оплаты исполнителей (общие для сайта, не привязаны к компании): доход по месяцам оплаченного срока
        $executorPending = 0;
        if (! $companyId) {
            $ex = ExecutorPayment::whereIn('status', ['paid', 'partially_refunded', 'refunded'])->whereNotNull('paid_at')
                ->when($from, fn ($q) => $q->where('paid_at', '>=', $from))
                ->when($to, fn ($q) => $q->where('paid_at', '<=', $to))
                ->get(['id', 'executor_profile_id', 'months', 'amount_kopecks', 'refunded_kopecks', 'status', 'paid_at', 'meta']);

            $exRefundRows = \App\Models\ExecutorRefund::query()
                ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
                ->when($to, fn ($q) => $q->where('created_at', '<=', $to));
            $exRefunded = (int) (clone $exRefundRows)->sum('amount_kopecks');

            if ($ex->isNotEmpty() || $exRefunded > 0) {
                $exCats = \App\Models\ExecutorProfile::withTrashed()->whereIn('id', $ex->pluck('executor_profile_id')->filter()->unique())->pluck('legal_form', 'id')->map(fn ($f) => $f === 'selfemployed' ? 'ind' : 'ent')->all();
                foreach ($ex as $e) {
                    $left = $e->status === 'refunded' ? 0 : max(0, (int) $e->amount_kopecks - (int) $e->refunded_kopecks);
                    $c = $exCats[$e->executor_profile_id] ?? 'ent';
                    $buyBase['executor'][$c] = ($buyBase['executor'][$c] ?? 0) + $left;
                }
                $exGross = (int) $ex->sum('amount_kopecks');
                $exNet = $exGross - $exRefunded;
                $exPending = (int) $ex->sum(fn ($e) => $this->executorState($e)['pending']);
                $exPending = min(max(0, $exPending), max(0, $exNet));

                $by['executor'] = ['gross' => $exGross, 'refunded' => $exRefunded, 'net' => $exNet, 'pending' => $exPending, 'available' => $exNet - $exPending];
                $gross += $exGross;
                $refunded += $exRefunded;
                $count += $ex->count();
                $executorPending = $exPending;
            }
        }

        // «В ожидании» — сколько всего ещё не оказано по всем оплатам на сейчас (не только по оплатам выбранного периода).
        // «Чистый доход» — сколько услуг оказано в выбранный период, даже если оплата была раньше.
        $paidAll = Payment::whereIn('status', ['paid', 'partially_refunded', 'refunded'])->whereNotNull('paid_at')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId));
        $pendingBy = [];

        foreach ((clone $paidAll)->distinct()->pluck('purpose') as $purpose) {
            if ($purpose === 'boost') {
                $sum = $this->pendingBoosts(clone $paidAll);
            } elseif ($purpose === 'subscription') {
                $sum = $this->pendingSubscriptions(clone $paidAll);
            } elseif ($purpose === 'plan') {
                $sum = $this->pendingPlans(clone $paidAll);
            } else {
                $held = (clone $paidAll)->where('purpose', $purpose)->where('paid_at', '>', now()->subDays(self::holdDays($purpose)));
                $sum = (int) (clone $held)->sum('amount_kopecks') - (int) (clone $held)->sum('refunded_kopecks');
            }

            $pendingBy[$purpose] = max(0, (int) $sum);
        }

        if (! $companyId) {
            $exAll = ExecutorPayment::whereIn('status', ['paid', 'partially_refunded', 'refunded'])->whereNotNull('paid_at')
                ->get(['id', 'months', 'amount_kopecks', 'refunded_kopecks', 'status', 'paid_at', 'meta']);
            $pendingBy['executor'] = max(0, (int) $exAll->sum(fn ($e) => $this->executorState($e)['pending']));
        }

        $recognized = $this->recognizedByPurpose($from, $to, $companyId);
        $taxBase = $this->taxBase;
        $rates = self::taxRates();
        $taxTotal = 0;
        $taxInd = 0;
        $taxEnt = 0;
        $taxRecognized = 0;
        $pending = 0;
        $available = 0;

        foreach (array_unique(array_merge(array_keys($by), array_keys($pendingBy), array_keys($recognized))) as $purpose) {
            $by[$purpose] ??= ['gross' => 0, 'refunded' => 0, 'net' => 0];
            $by[$purpose]['pending'] = $pendingBy[$purpose] ?? 0;
            $by[$purpose]['available'] = $recognized[$purpose] ?? 0;
            // Налог — с покупок периода; чистый доход — оказанные услуги за минусом налога, начисленного при их покупке
            $ti = (int) round(($buyBase[$purpose]['ind'] ?? 0) * $rates['ind'] / 100);
            $te = (int) round(($buyBase[$purpose]['ent'] ?? 0) * $rates['ent'] / 100);
            $tr = (int) round(($taxBase[$purpose]['ind'] ?? 0) * $rates['ind'] / 100) + (int) round(($taxBase[$purpose]['ent'] ?? 0) * $rates['ent'] / 100);
            $by[$purpose]['tax'] = $ti + $te;
            $by[$purpose]['net_income'] = $by[$purpose]['available'] - $tr;
            $taxRecognized += $tr;
            $taxInd += $ti;
            $taxEnt += $te;
            $taxTotal += $ti + $te;
            $pending += $by[$purpose]['pending'];
            $available += $by[$purpose]['available'];
        }

        $net = $gross - $refunded;

        // Спорные суммы: за них клиент вправе потребовать возврат в любой момент. Из «в ожидании» они вынесены, чтобы не считаться дважды.
        $disputed = 0;
        foreach ($this->disputedItems($companyId) as $item) {
            $disputed += $item['kopecks'];
            $by[$item['kind']] ??= ['gross' => 0, 'refunded' => 0, 'net' => 0, 'pending' => 0, 'available' => 0];
            $by[$item['kind']]['disputed'] = ($by[$item['kind']]['disputed'] ?? 0) + $item['kopecks'];

            $p = $item['payment'];

            // Пакеты вакансий: «в ожидании» уже посчитано без неиспользованных публикаций, повторно вычитать не нужно
            if ($item['kind'] === 'plan') {
                continue;
            }

            $inPending = $item['kind'] === 'subscription'
                ? ($p->paid_at && $p->paid_at->copy()->addDays(self::holdDays('subscription'))->gt($now = now()) ? $item['kopecks'] : 0)
                : $item['kopecks'];
            $inPending = min($inPending, $by[$item['kind']]['pending']);
            $by[$item['kind']]['pending'] -= $inPending;
            $pending -= $inPending;
        }

        return ['gross' => $gross, 'refunded' => $refunded, 'net' => $net, 'pending' => $pending, 'disputed' => $disputed,
            'available' => $available, 'tax' => $taxTotal, 'tax_ind' => $taxInd, 'tax_ent' => $taxEnt, 'tax_recognized' => $taxRecognized, 'net_income' => $available - $taxRecognized,
            'tax_base_ind' => array_sum(array_column($buyBase, 'ind')), 'tax_base_ent' => array_sum(array_column($buyBase, 'ent')),
            'count' => $count, 'byPurpose' => $by];
    }

    /**
     * Сверка за всё время: получено минус возвращено должно равняться доходу плюс «в ожидании» плюс спорные суммы.
     * Расхождение — ошибка учёта (или суммы, которые не попали ни в одну часть).
     *
     * @return array{gross:int, refunded:int, income:int, pending:int, disputed:int, gap:int}
     */
    public function reconcile(): array
    {
        $t = $this->totals();

        return [
            'gross' => $t['gross'], 'refunded' => $t['refunded'], 'income' => $t['available'], 'pending' => $t['pending'], 'disputed' => $t['disputed'],
            'gap' => $t['gross'] - $t['refunded'] - $t['available'] - $t['pending'] - $t['disputed'],
        ];
    }

    /**
     * Спорные месячные подписки: оплачены, а ни одна публикация по ним не использована (в том числе перенесённые).
     * Клиент вправе вернуть деньги за неиспользованное (ст. 782 ГК РФ), поэтому они не входят ни в доход, ни в ожидание,
     * пока администратор не признал их доходом или не вернул деньги.
     *
     * @return \Illuminate\Support\Collection<int, Payment>
     */
    public function disputedMonthly(?string $companyId = null)
    {
        $payments = Payment::where('purpose', 'subscription')
            ->whereIn('status', ['paid', 'partially_refunded'])
            ->whereNotNull('paid_at')
            ->whereNull('dispute_cleared_at')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->get(['id', 'company_id', 'plan_id', 'purpose', 'amount_kopecks', 'refunded_kopecks', 'status', 'paid_at', 'dispute_cleared_at']);

        if ($payments->isEmpty()) {
            return $payments;
        }

        $periods = Plan::whereIn('id', $payments->pluck('plan_id')->filter()->unique())->pluck('billing_period', 'id');
        $payments = $payments->filter(fn ($p) => ($periods[$p->plan_id] ?? 'month') !== 'year'
            && (int) $p->amount_kopecks - (int) $p->refunded_kopecks > 0);

        $stats = PublicationCredit::whereIn('payment_id', $payments->pluck('id'))
            ->selectRaw('payment_id, sum(used) as used_sum, sum(total) as total_sum')->groupBy('payment_id')->get()->keyBy('payment_id');

        return $payments->filter(fn ($p) => isset($stats[$p->id]) && (int) $stats[$p->id]->used_sum === 0 && (int) $stats[$p->id]->total_sum > 0)->values();
    }

    /**
     * Сколько по платежу не оказано и может быть возвращено по требованию клиента: неиспользованные публикации пакета
     * или неиспользованные дни приоритета (пока пакет не истёк). Для месячной подписки — вся сумма, если ничего не использовано.
     *
     * @return array{kopecks:int, units:int}
     */
    public function unusedOf(Payment $p): array
    {
        $now = now();
        $net = max(0, (int) $p->amount_kopecks - (int) $p->refunded_kopecks);

        if ($p->purpose === 'plan') {
            $st = $this->packStates(collect([$p]))[$p->id] ?? null;

            return ['kopecks' => $st['disputed'] ?? 0, 'units' => $st['unused_units'] ?? 0];
        }

        if ($p->purpose === 'boost') {
            $bought = max(1, (int) (((array) $p->meta)['days'] ?? 1));
            $days = (int) PriorityCredit::where('payment_id', $p->id)->get()
                ->filter(fn ($c) => ! $c->expires_at || $c->expires_at->gt($now))->sum(fn ($c) => max(0, (int) $c->total_days - (int) $c->used_days));

            return ['kopecks' => min($net, $days * (int) floor($p->amount_kopecks / $bought)), 'units' => $days];
        }

        if ($p->purpose === 'subscription') {
            $isDisputed = $this->disputedMonthly($p->company_id)->contains('id', $p->id);

            return ['kopecks' => $isDisputed ? $net : 0, 'units' => $isDisputed ? 1 : 0];
        }

        return ['kopecks' => 0, 'units' => 0];
    }

    /**
     * Все суммы, которые клиент вправе потребовать обратно: неиспользованные месячные подписки, публикации разовых пакетов
     * и дни приоритета.
     *
     * @return \Illuminate\Support\Collection<int, array{payment:Payment, kind:string, kopecks:int, units:int}>
     */
    public function disputedItems(?string $companyId = null)
    {
        $items = collect();

        foreach ($this->disputedMonthly($companyId) as $p) {
            $items->push(['payment' => $p, 'kind' => 'subscription', 'kopecks' => max(0, (int) $p->amount_kopecks - (int) $p->refunded_kopecks), 'units' => 1]);
        }

        $now = now();
        $statuses = ['paid', 'partially_refunded'];
        $cols = ['id', 'company_id', 'plan_id', 'purpose', 'amount_kopecks', 'refunded_kopecks', 'status', 'paid_at', 'meta'];

        $plans = Payment::where('purpose', 'plan')->whereIn('status', $statuses)
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->whereIn('id', PublicationCredit::select('payment_id')->whereNotNull('payment_id')->whereColumn('used', '<', 'total')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now)))
            ->get($cols);

        $boosts = Payment::where('purpose', 'boost')->whereIn('status', $statuses)
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->whereIn('id', PriorityCredit::select('payment_id')->whereNotNull('payment_id')->whereColumn('used_days', '<', 'total_days')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now)))
            ->get($cols);

        foreach ($plans->concat($boosts) as $p) {
            $u = $this->unusedOf($p);

            if ($u['kopecks'] > 0) {
                $items->push(['payment' => $p, 'kind' => $p->purpose, 'kopecks' => $u['kopecks'], 'units' => $u['units']]);
            }
        }

        return $items->sortByDesc(fn ($i) => $i['payment']->paid_at)->values();
    }

    /**
     * Доход, признанный в периоде [$from, $to] по видам услуг: услуга оказана в эти даты (сутки приоритета отработали,
     * вакансия завершила срок, прошёл месяц подписки и т. д.), даже если оплата была раньше. Возвраты уменьшают долю пропорционально.
     *
     * @return array<string,int>
     */
    public function recognizedByPurpose(?Carbon $from, ?Carbon $to, ?string $companyId = null): array
    {
        $now = now();
        $out = [];
        $this->taxBase = [];
        $emit = function (string $purpose, Carbon $at, int $amount, string $cat = 'ent') use (&$out, $from, $to, $now) {
            if ($amount < 1 || $at->gt($now) || ($from && $at->lt($from)) || ($to && $at->gt($to))) {
                return;
            }

            $out[$purpose] = ($out[$purpose] ?? 0) + $amount;
            $this->taxBase[$purpose][$cat] = ($this->taxBase[$purpose][$cat] ?? 0) + $amount;
        };

        $payments = Payment::whereIn('status', ['paid', 'partially_refunded', 'refunded'])->whereNotNull('paid_at')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->get(['id', 'company_id', 'plan_id', 'purpose', 'amount_kopecks', 'refunded_kopecks', 'status', 'paid_at', 'dispute_cleared_at', 'meta']);

        // Тип плательщика для налога: самозанятый (физлицо) — 4%, ИП и организации — 6%
        $companyCat = \App\Models\Company::whereIn('id', $payments->pluck('company_id')->filter()->unique())
            ->with('type:id,code')->get(['id', 'company_type_id'])
            ->mapWithKeys(fn ($c) => [$c->id => $c->type?->code === 'selfemployed' ? 'ind' : 'ent'])->all();
        $catOf = fn ($p) => $companyCat[$p->company_id] ?? 'ent';

        $net = fn ($p) => $p->status === 'refunded' ? 0 : max(0, (int) $p->amount_kopecks - (int) $p->refunded_kopecks);
        $scale = fn ($p, int $amount) => $p->amount_kopecks > 0 ? (int) round($amount * $net($p) / $p->amount_kopecks) : 0;
        $periods = Plan::whereIn('id', $payments->pluck('plan_id')->filter()->unique())->pluck('billing_period', 'id');

        $disputedIds = $this->disputedMonthly($companyId)->pluck('id')->flip()->all();

        // Подписки и прочее: по дате окончания срока удержания, годовые — по частям
        foreach ($payments as $p) {
            if ($p->purpose === 'subscription' && ($periods[$p->plan_id] ?? 'month') === 'year') {
                for ($k = 1; $k <= 12; $k++) {
                    $part = (int) floor($p->amount_kopecks * $k / 12) - (int) floor($p->amount_kopecks * ($k - 1) / 12);
                    $emit('subscription', $p->paid_at->copy()->addMonths($k), $scale($p, $part), $catOf($p));
                }
            } elseif (! in_array($p->purpose, ['plan', 'boost'], true)) {
                $at = $p->paid_at->copy()->addDays(self::holdDays($p->purpose));

                if ($p->purpose === 'subscription') {
                    if (isset($disputedIds[$p->id])) {
                        continue; // спорный платёж: доходом не считается, пока админ не признал
                    }

                    if ($p->dispute_cleared_at && $p->dispute_cleared_at->gt($at)) {
                        $at = $p->dispute_cleared_at;
                    }
                }

                $emit($p->purpose, $at, $net($p), $catOf($p));
            }
        }

        // Пакеты вакансий: доход — каждая использованная публикация по цене, по которой она куплена
        // (размещённая вакансия — в день размещения; неиспользованная после окончания срока пакета — в день окончания)
        $plans = $payments->where('purpose', 'plan')->values();
        foreach ($this->packStates($plans) as $pid => $state) {
            $cat = $catOf($plans->firstWhere('id', $pid) ?? $plans->first());

            foreach ($state['events'] as [$at, $amount]) {
                $emit('plan', $at, $amount, $cat);
            }
        }

        // Дни приоритета: каждые сутки — через 24 часа после начала, неиспользованные — когда пакет истёк
        $boosts = $payments->where('purpose', 'boost');
        if ($boosts->isNotEmpty()) {
            $credits = PriorityCredit::whereIn('payment_id', $boosts->pluck('id'))->get()->keyBy('id');
            $byPayment = $boosts->keyBy('id');

            $seen = [];
            VacancyBoost::whereNotNull('allocations')->where('created_at', '>=', $boosts->min('paid_at'))
                ->chunkById(500, function ($rows) use ($credits, $byPayment, $emit, $scale, $catOf, &$seen) {
                    foreach ($rows as $boost) {
                        $seq = [];
                        foreach ((array) $boost->allocations as $alloc) {
                            for ($i = 0; $i < (int) $alloc['days']; $i++) {
                                $seq[] = $alloc['credit_id'];
                            }
                        }

                        foreach ($seq as $j => $creditId) {
                            $credit = $credits[$creditId] ?? null;
                            $p = $credit ? ($byPayment[$credit->payment_id] ?? null) : null;

                            if ($j >= (int) $boost->days || ! $p) {
                                continue;
                            }

                            $seen[$creditId] = ($seen[$creditId] ?? 0) + 1;
                            $bought = max(1, (int) (((array) $p->meta)['days'] ?? 1));
                            $emit('boost', $boost->starts_at->copy()->addDays($j + 1), $scale($p, (int) floor($p->amount_kopecks / $bought)), $catOf($p));
                        }
                    }
                });

            foreach ($credits as $credit) {
                $p = $byPayment[$credit->payment_id] ?? null;

                if ($p) {
                    $orphan = max(0, (int) $credit->used_days - ($seen[$credit->id] ?? 0));
                    $bought0 = max(1, (int) (((array) $p->meta)['days'] ?? 1));
                    $emit('boost', $p->paid_at->copy()->addDay(), $scale($p, (int) floor($p->amount_kopecks / $bought0) * $orphan), $catOf($p));
                }

                if ($p && $credit->expires_at) {
                    $bought = max(1, (int) (((array) $p->meta)['days'] ?? 1));
                    $emit('boost', $credit->expires_at, $scale($p, (int) floor($p->amount_kopecks / $bought) * max(0, (int) $credit->total_days - (int) $credit->used_days)), $catOf($p));
                }
            }
        }

        // Оплаты исполнителей (общие для сайта): по месяцам оплаченного срока
        if (! $companyId) {
            $exRows = ExecutorPayment::whereIn('status', ['paid', 'partially_refunded', 'refunded'])->whereNotNull('paid_at')->get(['id', 'executor_profile_id', 'months', 'amount_kopecks', 'refunded_kopecks', 'status', 'paid_at', 'meta']);
            $exCat = \App\Models\ExecutorProfile::withTrashed()->whereIn('id', $exRows->pluck('executor_profile_id')->unique())->pluck('legal_form', 'id')->map(fn ($f) => $f === 'selfemployed' ? 'ind' : 'ent')->all();

            foreach ($exRows as $e) {
                $parts = max(1, (int) $e->months);
                $netE = max(0, (int) $e->amount_kopecks - self::executorRefunded($e));

                for ($k = 1; $k <= $parts; $k++) {
                    $part = (int) floor($e->amount_kopecks * $k / $parts) - (int) floor($e->amount_kopecks * ($k - 1) / $parts);
                    $emit('executor', $e->paid_at->copy()->addDays(\App\Services\ExecutorBillingService::paymentPeriodDays($e) * $k), $e->amount_kopecks > 0 ? (int) round($part * $netE / $e->amount_kopecks) : 0, $exCat[$e->executor_profile_id] ?? 'ent');
                }
            }
        }

        return $out;
    }

    /**
     * Подписки в ожидании. Месячная: вся сумма признаётся через 30 дней после оплаты.
     * Годовая делится на 12 равных частей, каждый прошедший с оплаты месяц делает доступной ещё одну часть.
     */
    private function pendingSubscriptions($paid): int
    {
        $payments = (clone $paid)->where('purpose', 'subscription')->get(['id', 'plan_id', 'amount_kopecks', 'refunded_kopecks', 'paid_at']);
        $periods = Plan::whereIn('id', $payments->pluck('plan_id')->filter()->unique())->pluck('billing_period', 'id');

        return (int) $payments->sum(fn ($p) => $this->subscriptionState($p, $periods[$p->plan_id] ?? 'month')['pending']);
    }

    public static function executorRefunded(ExecutorPayment $e): int
    {
        return $e->status === 'refunded' ? (int) $e->amount_kopecks : min((int) $e->amount_kopecks, (int) $e->refunded_kopecks);
    }

    /**
     * Оплата исполнителя за N месяцев размещения услуги: делится на N равных частей, каждый прошедший с оплаты месяц
     * делает доступной ещё одну часть (как годовая подписка).
     *
     * @return array{pending:int, earned:int, parts:int, done:int, schedule:array<int,array{0:Carbon,1:int}>}
     */
    public function executorState(ExecutorPayment $e): array
    {
        $parts = max(1, (int) $e->months);
        $net = max(0, (int) $e->amount_kopecks - self::executorRefunded($e));
        $step = \App\Services\ExecutorBillingService::paymentPeriodDays($e);
        $done = $e->paid_at ? min($parts, max(0, (int) floor($e->paid_at->diffInDays(now(), true) / $step))) : 0;

        return $this->monthlyState((int) $e->amount_kopecks, $net, $e->paid_at, $parts, $done, $step);
    }

    /** Общая раскладка по месяцам: что уже стало доходом, что ещё в ожидании и когда. */
    private function monthlyState(int $amount, int $net, ?Carbon $paidAt, int $parts, int $done, ?int $stepDays = null): array
    {
        $earned = (int) floor($amount * $done / $parts);
        $pending = $net - min($net, $earned);
        $schedule = [];
        $left = $pending;

        for ($k = $done + 1; $k <= $parts && $left > 0 && $paidAt; $k++) {
            $part = (int) floor($amount * $k / $parts) - (int) floor($amount * ($k - 1) / $parts);
            $take = min($part, $left);
            $schedule[] = [$stepDays ? $paidAt->copy()->addDays($stepDays * $k) : $paidAt->copy()->addMonths($k), $take];
            $left -= $take;
        }

        return ['pending' => $pending, 'earned' => min($net, $earned), 'parts' => $parts, 'done' => $done, 'schedule' => $schedule];
    }

    private function pendingPlans($paid): int
    {
        $payments = (clone $paid)->where('purpose', 'plan')->get(['id', 'plan_id', 'amount_kopecks', 'refunded_kopecks', 'status', 'paid_at', 'purpose', 'meta']);

        return (int) collect($this->packStates($payments))->sum('pending');
    }

    /**
     * Пакеты вакансий (и одиночная вакансия): раскладка каждой оплаты на части, которые вместе дают «получено минус возвращено».
     *  - доход: использованные публикации, то есть вакансии, размещённые по этой оплате, по цене одной вакансии на момент покупки
     *    (в пакете из 5 вакансий каждая стоит дешевле, чем одиночная), а также публикации, у которых истёк срок пакета;
     *  - в ожидании: публикации, зарезервированные при отправке вакансии на модерацию (если вакансию отклонят, публикация вернётся на баланс);
     *  - спорные: неиспользованные публикации, за которые клиент вправе потребовать деньги обратно по той же цене;
     *  - остаток от округлений и ручных частичных возвратов уходит в «в ожидании».
     * Цена одной вакансии берётся из платежа (meta.unit_kopecks), для старых платежей — из числа вакансий в тарифе:
     * после возврата число публикаций в пакете уменьшается, поэтому делить сумму на текущее число публикаций нельзя.
     *
     * @param  \Illuminate\Support\Collection<int,Payment>  $payments
     * @return array<string,array{unit:int, qty:int, net:int, earned:int, pending:int, disputed:int, unused_units:int, reserved_units:int, earned_units:int, events:array<int,array{0:Carbon,1:int}>}>  по id платежа
     */
    public function packStates($payments): array
    {
        $payments = $payments->filter(fn ($p) => $p->purpose === 'plan' && $p->paid_at)->values();

        if ($payments->isEmpty()) {
            return [];
        }

        $now = now();
        $credits = PublicationCredit::whereIn('payment_id', $payments->pluck('id'))->get()->groupBy('payment_id');
        $creditIds = $credits->flatten()->pluck('id');
        $planLimits = Plan::whereIn('id', $payments->pluck('plan_id')->filter()->unique())->pluck('vacancies_limit', 'id');

        $earnedBy = Vacancy::withTrashed()->whereIn('paid_credit_id', $creditIds)->get(['id', 'paid_credit_id', 'published_at', 'created_at', 'expires_at'])->groupBy('paid_credit_id');
        $reservedBy = Vacancy::whereIn('reserved_credit_id', $creditIds)->get(['id', 'reserved_credit_id'])->groupBy('reserved_credit_id');

        $out = [];

        foreach ($payments as $p) {
            $meta = (array) $p->meta;
            $mine = $credits[$p->id] ?? collect();
            $qty = max(1, (int) ($meta['qty'] ?? ($planLimits[$p->plan_id] ?? $mine->sum('total'))));
            $unit = (int) ($meta['unit_kopecks'] ?? floor($p->amount_kopecks / $qty));
            $net = $p->status === 'refunded' ? 0 : max(0, (int) $p->amount_kopecks - (int) $p->refunded_kopecks);

            $events = [];
            $reserved = 0;
            $unused = 0;

            // Пакет по условиям v2 (несколько вакансий, единая услуга): после первой использованной публикации клиент вправе вернуть
            // «оплачено минус использованные вакансии по полной цене одной» (это спорная сумма, пока пакет не истёк);
            // остальное становится доходом, когда закончится срок первой вакансии.
            $locked = ((int) ($meta['pack_terms'] ?? 1) >= 2) && $qty > 1 && (int) $mine->sum('used') > 0;
            $offerAmt = 0;

            if ($locked) {
                $vacs = $mine->flatMap(fn ($c) => $earnedBy[$c->id] ?? collect());
                $reserved = (int) $mine->sum(fn ($c) => ($reservedBy[$c->id] ?? collect())->count());
                $unused = (int) $mine->sum(fn ($c) => max(0, (int) $c->total - (int) $c->used));

                // Часть суммы, которую компания вправе вернуть по заявлению (оплачено минус стоимость использованных вакансий),
                // остаётся спорной, пока пакет не истёк; она становится доходом при истечении срока пакета.
                $stock = (int) $mine->sum(fn ($c) => max(0, (int) $c->total - (int) $c->used));
                if ($stock > 0 && $p->status !== 'refunded') {
                    $offerAmt = min($net, max(0, $net - $this->usedValue((int) $mine->sum('used'))['amount']));
                }
                $expiry = $mine->max(fn ($c) => $c->expires_at?->getTimestamp());
                $expired = $expiry && $expiry <= $now->getTimestamp();

                if ($vacs->isNotEmpty()) {
                    $first = $vacs->sortBy(fn ($v) => ($v->published_at ?: $v->created_at ?: $p->paid_at)->getTimestamp())->first();
                    $start = $first->published_at ?: $first->created_at ?: $p->paid_at;
                    $end = $first->expires_at ?: $start->copy()->addDays(\App\Services\CreditService::termDaysOf($first->paid_credit_id ?? null));
                    $events[] = [$end->copy(), $net - $offerAmt];
                } else {
                    $offerAmt = 0;
                }

                if ($offerAmt > 0 && $expired) {
                    $events[] = [\Illuminate\Support\Carbon::createFromTimestamp($expiry), $offerAmt];
                    $offerAmt = 0;
                }
                $mine = collect();
            }

            foreach ($mine as $credit) {
                $used = (int) $credit->used;
                $vacs = $earnedBy[$credit->id] ?? collect();
                $earnedUnits = min($used, $vacs->count());
                $reservedUnits = min($used - $earnedUnits, ($reservedBy[$credit->id] ?? collect())->count());
                $legacyUnits = max(0, $used - $earnedUnits - $reservedUnits); // списана, но записи о размещении нет (старые данные)

                foreach ($vacs->take($earnedUnits) as $v) {
                    $events[] = [($v->published_at ?: $v->created_at ?: $p->paid_at)->copy(), $unit];
                }

                for ($i = 0; $i < $legacyUnits; $i++) {
                    $events[] = [$p->paid_at->copy(), $unit];
                }

                $reserved += $reservedUnits;
                $free = max(0, (int) $credit->total - $used);

                if ($free > 0) {
                    if ($credit->expires_at && $credit->expires_at->lte($now)) {
                        for ($i = 0; $i < $free; $i++) {
                            $events[] = [$credit->expires_at->copy(), $unit]; // пакет истёк: услуга больше недоступна
                        }
                    } else {
                        $unused += $free;
                    }
                }
            }

            usort($events, fn ($a, $b) => $a[0] <=> $b[0]);

            // Доход не больше оставшейся суммы оплаты
            $left = $net;
            foreach ($events as $i => [$at, $amount]) {
                $take = min($amount, $left);
                $events[$i] = [$at, $take];
                $left -= $take;
            }

            $events = array_values(array_filter($events, fn ($e) => $e[1] > 0));
            // Часть дохода, срок которой ещё не наступил (конец первой вакансии пакета), пока в ожидании
            $future = (int) collect($events)->filter(fn ($e) => $e[0]->gt($now))->sum(fn ($e) => $e[1]);
            $earned = $net - $left - $future;
            $reservedK = min($left, $reserved * $unit);
            $disputed = $locked ? min($left, $offerAmt) : min($left - $reservedK, $unused * $unit);

            $out[$p->id] = [
                'unit' => $unit, 'qty' => $qty, 'net' => $net, 'earned' => $earned,
                'pending' => $left - $disputed + $future, 'disputed' => $disputed, 'locked' => $locked,
                'unused_units' => $unused, 'reserved_units' => $reserved, 'earned_units' => count($events),
                'events' => $events,
            ];
        }

        return $out;
    }

    /**
     * Состояние платежа за подписку: сколько ещё в ожидании и когда части станут доходом.
     *
     * @return array{pending:int, schedule:array<int,array{0:Carbon,1:int}>}
     */
    private function subscriptionState(Payment $p, string $billing): array
    {
        if (! $p->paid_at) {
            return ['pending' => 0, 'schedule' => []];
        }

        $net = max(0, (int) $p->amount_kopecks - (int) $p->refunded_kopecks);

        if ($billing === 'year') {
            $done = min(12, max(0, (int) floor($p->paid_at->diffInMonths(now(), true))));

            return $this->monthlyState((int) $p->amount_kopecks, $net, $p->paid_at, 12, $done);
        }

        $at = $p->paid_at->copy()->addDays(self::holdDays('subscription'));
        $pending = $at->lte(now()) ? 0 : $net;

        return ['pending' => $pending, 'schedule' => $pending > 0 ? [[$at, $pending]] : []];
    }

    private function pendingBoosts($paid): int
    {
        return (int) collect($this->boostState((clone $paid)->where('purpose', 'boost')->get(['id', 'amount_kopecks', 'refunded_kopecks', 'paid_at', 'meta'])))
            ->sum('pending');
    }

    /**
     * Состояние платежей за дни приоритета. Каждые сутки приоритета становятся доходом через 24 часа после начала,
     * ждать окончания всей вакансии не нужно. Неиспользованные сутки остаются в ожидании,
     * пока не будут использованы или не истечёт срок пакета.
     *
     * @param  \Illuminate\Support\Collection<int,Payment>  $payments
     * @return array<int,array{pending:int, dated:array<int,array{0:Carbon,1:int}>, undated:int}>  по id платежа
     */
    private function boostState($payments): array
    {
        if ($payments->isEmpty()) {
            return [];
        }

        $credits = PriorityCredit::whereIn('payment_id', $payments->pluck('id'))->get()->keyBy('id');
        $now = now();

        // Сколько суток каждого пакета уже отработано и когда отработают остальные начатые или запланированные
        $earnedDays = [];
        $seenDays = []; // сколько суток пакета видно в записях о применении
        $futureDays = []; // credit_id => [Carbon, ...]
        $since = $payments->min('paid_at');

        VacancyBoost::whereNotNull('allocations')->where('created_at', '>=', $since)
            ->chunkById(500, function ($boosts) use ($credits, &$earnedDays, &$futureDays, &$seenDays, $now) {
                foreach ($boosts as $boost) {
                    $days = (int) $boost->days;
                    $elapsed = $boost->ends_at->lte($now)
                        ? $days
                        : min($days, max(0, (int) floor($boost->starts_at->diffInSeconds($now, false) / 86400)));

                    // Развёртываем применение в последовательность суток: сутки j относятся к пакету seq[j]
                    $seq = [];
                    foreach ((array) $boost->allocations as $alloc) {
                        for ($i = 0; $i < (int) $alloc['days']; $i++) {
                            $seq[] = $alloc['credit_id'];
                        }
                    }

                    foreach ($seq as $j => $creditId) {
                        if ($j >= $days || ! $credits->has($creditId)) {
                            continue;
                        }

                        $seenDays[$creditId] = ($seenDays[$creditId] ?? 0) + 1;

                        if ($j < $elapsed) {
                            $earnedDays[$creditId] = ($earnedDays[$creditId] ?? 0) + 1;
                        } else {
                            $futureDays[$creditId][] = $boost->starts_at->copy()->addDays($j + 1);
                        }
                    }
                }
            });

        $out = [];

        foreach ($payments as $p) {
            $bought = max(1, (int) (((array) $p->meta)['days'] ?? 1));
            $unit = (int) floor($p->amount_kopecks / $bought);
            $earned = 0;
            $dated = [];
            $undated = 0;

            foreach ($credits->where('payment_id', $p->id) as $credit) {
                $earned += $earnedDays[$credit->id] ?? 0;
                // Сутки списаны из пакета, но записи о применении нет (старые данные): услуга оказана
                $earned += max(0, (int) $credit->used_days - ($seenDays[$credit->id] ?? 0));

                if ($credit->expires_at && $credit->expires_at->lte($now)) {
                    // Пакет истёк, сутки не использованы: услуга больше недоступна, доход признаётся
                    $earned += max(0, (int) $credit->total_days - (int) $credit->used_days);
                    continue;
                }

                foreach ($futureDays[$credit->id] ?? [] as $at) {
                    $dated[] = [$at, $unit];
                }

                // Свободные сутки пакета: когда их применят, неизвестно
                $undated += max(0, (int) $credit->total_days - (int) $credit->used_days) * $unit;
            }

            $net = max(0, (int) $p->amount_kopecks - (int) $p->refunded_kopecks);
            $pending = $net - min($net, (int) floor($p->amount_kopecks * min($bought, $earned) / $bought));

            // Не больше, чем осталось в ожидании (после возвратов): сначала отсекаются последние сутки
            usort($dated, fn ($a, $b) => $a[0] <=> $b[0]);
            $left = $pending;

            foreach ($dated as $i => [$at, $amount]) {
                $take = min($amount, $left);
                $dated[$i] = [$at, $take];
                $left -= $take;
            }

            $out[$p->id] = [
                'pending' => $pending,
                'dated' => array_values(array_filter($dated, fn ($d) => $d[1] > 0)),
                'undated' => min($undated, $left),
            ];
        }

        return $out;
    }

    /**
     * Прогноз: сколько чистого дохода ещё ожидается и когда, если никто ничего не отменит и не потребует возврата.
     *
     * @return array{months:array<string,array<string,int>>, undated:int, total:int, first:?Carbon, last:?Carbon}
     */
    public function forecast(): array
    {
        $payments = Payment::whereIn('status', ['paid', 'partially_refunded'])->whereNotNull('paid_at')
            ->get(['id', 'plan_id', 'purpose', 'amount_kopecks', 'refunded_kopecks', 'paid_at', 'meta']);

        $periods = Plan::whereIn('id', $payments->pluck('plan_id')->filter()->unique())->pluck('billing_period', 'id');
        $months = [];
        $undated = 0;
        $first = null;
        $last = null;

        $add = function (Carbon $at, string $purpose, int $amount) use (&$months, &$first, &$last) {
            if ($amount < 1) {
                return;
            }

            $key = $at->format('Y-m');
            $months[$key] ??= ['plan' => 0, 'subscription' => 0, 'boost' => 0, 'executor' => 0, 'total' => 0];
            $months[$key][$purpose] += $amount;
            $months[$key]['total'] += $amount;
            $first = ($first === null || $at->lt($first)) ? $at : $first;
            $last = ($last === null || $at->gt($last)) ? $at : $last;
        };

        // Пакеты вакансий: в ожидании остаются только публикации на модерации, они станут доходом сразу после решения
        foreach ($this->packStates($payments->where('purpose', 'plan')->values()) as $state) {
            $add(now(), 'plan', $state['pending']);
        }

        foreach (ExecutorPayment::whereIn('status', ['paid', 'partially_refunded'])->whereNotNull('paid_at')->get(['id', 'months', 'amount_kopecks', 'refunded_kopecks', 'status', 'paid_at', 'meta']) as $e) {
            foreach ($this->executorState($e)['schedule'] as [$at, $amount]) {
                $add($at, 'executor', $amount);
            }
        }

        foreach ($payments->where('purpose', 'subscription') as $p) {
            foreach ($this->subscriptionState($p, $periods[$p->plan_id] ?? 'month')['schedule'] as [$at, $amount]) {
                $add($at, 'subscription', $amount);
            }
        }

        foreach ($this->boostState($payments->where('purpose', 'boost')->values()) as $state) {
            foreach ($state['dated'] as [$at, $amount]) {
                $add($at, 'boost', $amount);
            }

            $undated += $state['undated'];
        }

        ksort($months);

        return [
            'months' => $months,
            'undated' => $undated,
            'total' => (int) collect($months)->sum('total') + $undated,
            'first' => $first,
            'last' => $last,
        ];
    }

    /**
     * Границы периода по выбору администратора (те же правила, что на странице «Финансы»).
     *
     * @return array{0:?Carbon,1:?Carbon}
     *
     * @throws \InvalidArgumentException  если свои даты указаны неверно
     */
    public function range(string $period, string $from = '', string $to = ''): array
    {
        $period = array_key_exists($period, self::PERIODS) ? $period : 'month';

        if ($period !== 'custom') {
            return [$this->periodStart($period), null];
        }

        try {
            $a = Carbon::createFromFormat('Y-m-d', $from)->startOfDay();
            $b = Carbon::createFromFormat('Y-m-d', $to)->endOfDay();
        } catch (\Throwable) {
            throw new \InvalidArgumentException('Укажите период полностью.');
        }

        if ($b->lt($a)) {
            throw new \InvalidArgumentException('Конец периода не может быть раньше начала.');
        }

        return [$a, $b];
    }

    /**
     * Единая лента: платежи и возвраты по дате.
     *
     * @param  string  $kind  all | purchases | refunds | unpaid
     */
    public function ledger(string $kind, ?Carbon $from, string $search, ?int $perPage = 15, ?Carbon $to = null, string $purpose = 'all', string $status = 'all')
    {
        $search = trim($search);

        // Номер счёта (SL-2026-E000008: E — оплата исполнителя): ищем именно этот платёж и его возвраты, за любой период
        $invoice = preg_match('/^SL-\d{4}-(E?)0*(\d+)$/iu', $search, $m) ? ['executor' => strtoupper($m[1]) === 'E', 'number' => (int) $m[2]] : null;

        $apply = function ($q, string $dateExpr, string $nameExpr = 'c.name', string $innExpr = 'c.inn', bool $executor = false) use ($from, $to, $search, $invoice) {
            if ($invoice) {
                // счёт другого типа (компании/исполнителя) — в этой части выборки ничего
                $invoice['executor'] === $executor ? $q->where('p.number', $invoice['number']) : $q->whereRaw('1 = 0');

                return $q;
            }
            if ($from) {
                $q->whereRaw("{$dateExpr} >= ?", [$from]);
            }
            if ($to) {
                $q->whereRaw("{$dateExpr} <= ?", [$to]);
            }
            if ($search !== '') {
                $q->where(fn ($w) => $w->where($nameExpr, 'ilike', "%{$search}%")->orWhere($innExpr, 'like', "{$search}%"));
            }

            return $q;
        };

        $payments = DB::table('payments as p')->join('companies as c', 'c.id', '=', 'p.company_id')->leftJoin('plans as pl', 'pl.id', '=', 'p.plan_id')
            ->selectRaw("'payment' as kind, 'company'::text as source, p.id as id, p.id as payment_id, p.number as payment_number, p.company_id, case when c.deleted_at is not null then 'Удалённый аккаунт (обезличено)' else c.name end as company_name, case when c.deleted_at is not null then null else c.inn end as inn,
                coalesce(p.paid_at, p.created_at) as at, p.purpose as purpose, p.amount_kopecks as amount,
                p.refunded_kopecks as refunded, p.status as status, null::text as note, p.provider as provider, p.paid_at as paid_at, pl.billing_period::text as period");
        $apply($payments, 'coalesce(p.paid_at, p.created_at)');

        $exPayments = DB::table('executor_payments as p')->join('executor_profiles as e', 'e.id', '=', 'p.executor_profile_id')
            ->selectRaw("'payment' as kind, 'executor'::text as source, p.id as id, p.id as payment_id, p.number as payment_number, null::char(26) as company_id, case when e.deleted_at is not null then 'Удалённый аккаунт (обезличено)' else e.display_name end as company_name, case when e.deleted_at is not null then null else e.inn end as inn,
                coalesce(p.paid_at, p.created_at) as at, 'executor'::text as purpose, p.amount_kopecks as amount,
                p.refunded_kopecks as refunded, p.status as status,
                (case when coalesce((p.meta::jsonb->>'bonus_days')::int, 0) > 0 then 'Срок: оплачено ' || (p.months * coalesce((p.meta::jsonb->>'period_days')::int, 30))::text || ' дн. + ' || (p.meta::jsonb->>'bonus_days') || ' дн. бесплатных первых дней (в доход не входят)' end) as note,
                p.provider as provider, p.paid_at as paid_at, (p.months::text || 'm') as period");
        $apply($exPayments, 'coalesce(p.paid_at, p.created_at)', 'e.display_name', 'e.inn', true);

        if ($kind === 'purchases') {
            $payments->whereIn('p.status', ['paid', 'partially_refunded', 'refunded']);
            $exPayments->whereIn('p.status', ['paid', 'partially_refunded', 'refunded']);
        } elseif ($kind === 'unpaid') {
            $payments->whereIn('p.status', ['pending', 'failed']);
            $exPayments->whereIn('p.status', ['pending', 'failed']);
        }

        $refunds = DB::table('refunds as r')->join('payments as p', 'p.id', '=', 'r.payment_id')->join('companies as c', 'c.id', '=', 'p.company_id')
            ->selectRaw("'refund' as kind, 'company'::text as source, r.id as id, r.payment_id, p.number as payment_number, p.company_id, case when c.deleted_at is not null then 'Удалённый аккаунт (обезличено)' else c.name end as company_name, case when c.deleted_at is not null then null else c.inn end as inn,
                r.created_at as at, p.purpose as purpose, r.amount_kopecks as amount,
                0 as refunded, 'refunded' as status, r.reason as note, p.provider as provider, null::timestamp as paid_at, null::text as period");
        $apply($refunds, 'r.created_at');

        $exRefunds = DB::table('executor_refunds as r')->join('executor_payments as p', 'p.id', '=', 'r.executor_payment_id')->join('executor_profiles as e', 'e.id', '=', 'p.executor_profile_id')
            ->selectRaw("'refund' as kind, 'executor'::text as source, r.id as id, r.executor_payment_id as payment_id, p.number as payment_number, null::char(26) as company_id, case when e.deleted_at is not null then 'Удалённый аккаунт (обезличено)' else e.display_name end as company_name, case when e.deleted_at is not null then null else e.inn end as inn,
                r.created_at as at, 'executor'::text as purpose, r.amount_kopecks as amount,
                0 as refunded, 'refunded' as status, r.reason as note, p.provider as provider, null::timestamp as paid_at, null::text as period");
        $apply($exRefunds, 'r.created_at', 'e.display_name', 'e.inn', true);

        $union = match ($kind) {
            'refunds' => $refunds->unionAll($exRefunds),
            'purchases', 'unpaid' => $payments->unionAll($exPayments),
            default => $payments->unionAll($exPayments)->unionAll($refunds)->unionAll($exRefunds),
        };

        $query = DB::query()->fromSub($union, 't')
            ->when(in_array($purpose, array_keys(\App\Models\Payment::PURPOSES), true), fn ($q) => $q->where('purpose', $purpose))
            ->when(in_array($status, ['pending', 'paid', 'failed', 'partially_refunded', 'refunded'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('at')->orderByDesc('source')->orderByDesc('id');

        // Без постраничного вывода: для выгрузки в PDF
        return $perPage === null ? $query->get() : $query->paginate($perPage);
    }
}
