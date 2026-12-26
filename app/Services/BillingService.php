<?php

namespace App\Services;

use App\Models\BoostOption;
use App\Models\Company;
use App\Models\Payment;
use App\Models\AdminAuditLog;
use App\Models\Plan;
use App\Models\Refund;
use App\Models\User;
use App\Models\Subscription;
use App\Models\Vacancy;
use App\Models\VacancyBoost;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class BillingService
{
    public function __construct(
        private CreditService $credits,
        private NotificationService $notes,
        private AdminNotificationService $adminNotes,
    ) {
    }

    public function createPlanPayment(Company $company, Plan $plan, ?string $promoCode = null): Payment
    {
        if ($plan->type === 'subscription' && ! \App\Support\Features::subscriptions()) {
            throw new DomainException('Подписки сейчас не продаются. Выберите пакет вакансий.');
        }

        $amount = $plan->price_kopecks;
        $qty = max(1, (int) $plan->vacancies_limit);
        // Цена одной вакансии фиксируется в платеже: по ней считаются возврат и доход, даже если тариф потом изменится
        $meta = $plan->type === 'subscription' ? null : ['qty' => $qty, 'unit_kopecks' => (int) floor($amount / $qty), 'price_before' => $amount];
        // Пакет из нескольких вакансий — единая услуга (условия v2): после первой использованной публикации возврат только части по заявлению
        if ($meta && $qty > 1) {
            $meta['pack_terms'] = 2;
        }

        if ($promoCode !== null && trim($promoCode) !== '') {
            $promos = app(PromoService::class);
            $promo = $promos->check($promoCode, 'plan', $company->user);
            $discount = $promos->discount($promo, $amount);
            $amount -= $discount;
            $meta = (array) $meta + ['promo_id' => $promo->id, 'promo_code' => $promo->code, 'promo_discount' => $discount, 'price_before' => $plan->price_kopecks];

            if ($plan->type !== 'subscription') {
                $meta['unit_kopecks'] = (int) floor($amount / $qty);
            }
        }

        return Payment::create([
            'company_id' => $company->id,
            'purpose' => $plan->type === 'subscription' ? 'subscription' : 'plan',
            'plan_id' => $plan->id,
            'amount_kopecks' => $amount,
            'status' => 'pending',
            'provider' => config('services.payments.driver'),
            'meta' => $meta,
        ]);
    }

    /** Покупка суток приоритета (пакет). Применяются к вакансиям потом, из «Тарифов». */
    /**
     * Платёж за недостающие сутки приоритета: каждые сутки по цене тарифа на 1 день.
     * После оплаты сутки попадают в пакет и сразу применяются к вакансии $vacancyId на $totalDays суток.
     */
    public function createPriorityPayment(Company $company, int $buyDays, ?string $vacancyId = null, ?int $totalDays = null): Payment
    {
        if (! \App\Support\Features::priority()) {
            throw new DomainException('Приоритетное размещение сейчас недоступно.');
        }

        if ($buyDays < 1 || $buyDays > 365) {
            throw new DomainException('Укажите число дней от 1 до 365.');
        }

        $oneDay = BoostOption::where('is_active', true)->where('days', 1)->first();

        if (! $oneDay) {
            throw new DomainException('Тариф на приоритет сейчас недоступен.');
        }

        return Payment::create([
            'company_id' => $company->id,
            'purpose' => 'boost',
            'boost_option_id' => $oneDay->id,
            'amount_kopecks' => $oneDay->price_kopecks * $buyDays,
            'status' => 'pending',
            'provider' => config('services.payments.driver'),
            'meta' => ['days' => $buyDays, 'vacancy_id' => $vacancyId, 'apply_days' => $totalDays ?? $buyDays],
        ]);
    }

    public function checkoutUrl(Payment $payment): string
    {
        return \App\Support\PaymentDriver::robokassa()
            ? route('pay.robokassa', ['kind' => 'c', 'id' => $payment->id])
            : route('cabinet.payments.fake', $payment);
    }

    public function fulfill(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            // Только ожидающий платёж: оплаченный, возвращённый или отменённый повторно не исполняется
            if ($payment->status !== 'pending') {
                return;
            }

            $payment->update(['status' => 'paid', 'paid_at' => now()]);
            $company = $payment->company;
            app(PromoService::class)->redeem('plan', $payment, (int) $company->user_id);

            match ($payment->purpose) {
                'plan' => $this->fulfillPlan($company, $payment),
                'subscription' => $this->fulfillSubscription($company, $payment),
                'boost' => $this->fulfillBoost($payment),
            };

            $this->notes->paymentPaid($company, $payment);
            $this->adminNotes->paymentPaid($payment);
        });
    }

    private function fulfillPlan(Company $company, Payment $payment): void
    {
        $plan = Plan::findOrFail($payment->plan_id);
        // Разовый пакет действует ограниченное время, если его не использовать
        $expires = now()->addMonths((int) config('slonj.pack_months', 12));
        $this->credits->grant($company, 'purchase', $plan->vacancies_limit, $expires, $payment->id);
    }

    private function fulfillSubscription(Company $company, Payment $payment): void
    {
        $plan = Plan::findOrFail($payment->plan_id);

        // Смена тарифа: прежняя подписка завершается, неиспользованные публикации сохраняются до конца её периода
        $company->subscriptions()->whereIn('status', ['active', 'canceled'])->update([
            'status' => 'expired',
            'auto_renew' => false,
        ]);

        $sub = Subscription::create([
            'company_id' => $company->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'auto_renew' => true,
            'starts_at' => now(),
            'current_period_end' => $this->periodEnd(now(), $plan),
        ]);

        $this->grantSubscriptionCredit($sub, $plan, $payment->id, now());
    }

    /** Конец оплаченного периода: год или 30 дней. */
    private function periodEnd(CarbonInterface $from, Plan $plan): CarbonInterface
    {
        return $plan->billing_period === 'year' ? $from->copy()->addYear() : $from->copy()->addDays($plan->period_days ?: 30);
    }

    /**
     * Выдаёт публикации подписки. Месячная подписка — всё сразу на период.
     * Годовая — по одной месячной порции; следующая выдаётся планировщиком (см. grantDueCredits).
     */
    private function grantSubscriptionCredit(Subscription $sub, Plan $plan, ?string $paymentId, CarbonInterface $from): void
    {
        $periodEnd = $sub->current_period_end;
        $expires = $periodEnd;
        $next = null;

        if ($plan->billing_period === 'year') {
            $chunkEnd = $from->copy()->addMonthNoOverflow();
            $expires = $chunkEnd->lessThan($periodEnd) ? $chunkEnd : $periodEnd;
            $next = $chunkEnd->lessThan($periodEnd) ? $chunkEnd : null;
        }

        $this->credits->grant($sub->company, 'subscription', $plan->vacancies_limit, $expires, $paymentId, $sub->id);
        $sub->update(['next_credit_at' => $next]);
    }

    /**
     * Перенос: если за оплаченный месяц не размещено ни одной вакансии (ни одна публикация подписки не использована),
     * публикации этого месяца один раз сохраняются ещё на один период. Если вакансия размещена, подписка считается использованной,
     * остаток лимита не переносится. Годовых подписок не касается. Возвращает число перенесённых порций.
     */
    public function carryUnusedMonths(): int
    {
        $credits = \App\Models\PublicationCredit::where('source', 'subscription')->whereNotNull('subscription_id')
            ->whereNull('carried_at')->whereNotNull('expires_at')->where('expires_at', '<=', now())
            ->whereColumn('used', '<', 'total')->where('used', 0)->get();

        $subs = Subscription::with(['plan', 'company'])->whereIn('id', $credits->pluck('subscription_id')->unique())->get()->keyBy('id');
        $n = 0;

        foreach ($credits as $credit) {
            $sub = $subs[$credit->subscription_id] ?? null;

            if (! $sub || ! $sub->plan || $sub->plan->billing_period === 'year') {
                continue;
            }

            $days = ($sub->plan->period_days ?: 30) * max(1, (int) config('slonj.subscription_carry_periods', 1));
            $until = $credit->expires_at->copy()->addDays($days);
            $until = $until->lte(now()) ? now()->addDays($days) : $until;

            $credit->forceFill(['expires_at' => $until, 'carried_at' => now()])->save();
            app(NotificationService::class)->subscriptionCarried($sub, (int) $credit->total, $until);
            $n++;
        }

        return $n;
    }

    /** Ежемесячная выдача публикаций по годовым подпискам. Возвращает число выданных порций. */
    public function grantDueCredits(Subscription $sub): int
    {
        $given = 0;
        $plan = $sub->plan;

        while ($sub->next_credit_at && $sub->next_credit_at->lessThanOrEqualTo(now())
            && $sub->current_period_end->greaterThan($sub->next_credit_at)
            && in_array($sub->status, ['active', 'canceled'], true)) {
            $from = $sub->next_credit_at->copy();
            $payment = \App\Models\PublicationCredit::where('subscription_id', $sub->id)->whereNotNull('payment_id')->latest('id')->value('payment_id');

            $this->grantSubscriptionCredit($sub, $plan, $payment, $from);
            $sub->refresh();
            $given++;
        }

        return $given;
    }

    private function fulfillBoost(Payment $payment): void
    {
        $meta = (array) $payment->meta;
        $days = (int) ($meta['days'] ?? 0);

        if ($days < 1) {
            return;
        }

        $priority = app(PriorityService::class);
        $company = $payment->company;
        $priority->grant($company, $days, $payment->id);

        // Сразу применяем к выбранной вакансии. Если это уже невозможно (вакансию сняли, срок вышел),
        // оплаченные сутки остаются в пакете и доступны для других вакансий.
        $vacancyId = $meta['vacancy_id'] ?? null;
        $apply = (int) ($meta['apply_days'] ?? 0);

        if ($vacancyId && $apply > 0 && ($vacancy = Vacancy::where('company_id', $company->id)->find($vacancyId))) {
            try {
                $priority->apply($company, $vacancy, $apply);
            } catch (DomainException $e) {
                report($e);
            }
        }
    }

    public function cancelSubscription(Subscription $sub): void
    {
        $sub->update(['status' => 'canceled', 'auto_renew' => false, 'canceled_at' => now()]);
        $this->adminNotes->subscriptionCanceled($sub->company, $sub);
    }

    /** Автопродление. С реальным провайдером тут будет рекуррентное списание. */
    public function renew(Subscription $sub): bool
    {
        if (! \App\Support\Features::subscriptions() || config('services.payments.driver') !== 'fake') {
            return false;
        }

        $plan = $sub->plan;
        $payment = Payment::create([
            'company_id' => $sub->company_id,
            'purpose' => 'subscription',
            'plan_id' => $plan->id,
            'amount_kopecks' => $plan->price_kopecks,
            'status' => 'paid',
            'provider' => 'fake',
            'paid_at' => now(),
        ]);

        $from = $sub->current_period_end->copy();
        $sub->update(['current_period_end' => $this->periodEnd($from, $plan)]);
        $this->grantSubscriptionCredit($sub->refresh(), $plan, $payment->id, $from);
        $this->adminNotes->paymentPaid($payment);

        return true;
    }

    /**
     * Возврат полный или частичный. Сумма — в копейках, не больше остатка по платежу.
     * Если $revoke = true, оплаченные услуги отзываются (неиспользованные публикации, подписка, приоритет).
     *
     * Если платёж оплачен через Robokassa, деньги возвращаются через её API (requestId — в provider_refund_id),
     * иначе (тестовая кнопка, ручная оплата) деньги возвращаются вручную.
     */
    public function refund(Payment $payment, int $kopecks, string $reason, ?User $admin, bool $revoke = false): Refund
    {
        return DB::transaction(function () use ($payment, $kopecks, $reason, $admin, $revoke) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! in_array($payment->status, ['paid', 'partially_refunded'], true)) {
                throw new DomainException('Вернуть можно только оплаченный платёж.');
            }

            $left = $payment->refundable();

            if ($kopecks < 1) {
                throw new DomainException('Сумма возврата должна быть больше нуля.');
            }
            if ($kopecks > $left) {
                throw new DomainException('Сумма возврата больше доступного остатка: '.\App\Support\Money::format($left).'.');
            }

            $refund = Refund::create([
                'payment_id' => $payment->id,
                'admin_id' => $admin?->id,
                'amount_kopecks' => $kopecks,
                'reason' => $reason,
                'revoked' => $revoke,
            ]);

            // Оплачено через Robokassa: деньги возвращаются через её API. Отказ Robokassa отменяет весь возврат на сайте
            $gateway = app(\App\Payments\GatewayService::class)->refund($payment, $kopecks, 'refund', (string) $refund->id);
            if ($gateway?->request_id) {
                $refund->update(['provider_refund_id' => $gateway->request_id]);
            }

            $total = $payment->refunded_kopecks + $kopecks;
            $payment->update([
                'refunded_kopecks' => $total,
                'status' => $total >= $payment->amount_kopecks ? 'refunded' : 'partially_refunded',
            ]);

            if ($revoke) {
                $this->revokeServices($payment);
            }

            if ($admin) {
                AdminAuditLog::create([
                    'admin_id' => $admin->id,
                    'action' => 'payment.refund',
                    'subject_type' => 'payment',
                    'subject_id' => $payment->id,
                    'details' => ['amount_kopecks' => $kopecks, 'revoked' => $revoke, 'reason' => $reason],
                ]);
            } else {
                \App\Models\AccessLog::record('refund.self', $payment->company?->user_id, 'payment', $payment->id, ['amount_kopecks' => $kopecks, 'reason' => $reason]);
            }

            $this->notes->paymentRefunded($payment->company, $payment, $kopecks, $revoke);

            return $refund;
        });
    }

    /**
     * Сколько можно вернуть по кнопке в кабинете без заявления (в копейках; 0 — кнопки нет):
     * месячная подписка без единой использованной публикации — вся сумма;
     * разовый пакет вакансий и дни приоритета — стоимость неиспользованных публикаций или суток.
     */
    public function selfRefundAmount(Payment $payment): int
    {
        if (! in_array($payment->purpose, ['subscription', 'plan', 'boost'], true) || ! in_array($payment->status, ['paid', 'partially_refunded'], true)) {
            return 0;
        }

        if ($payment->purpose === 'subscription') {
            if ($payment->status !== 'paid' || (int) $payment->refunded_kopecks > 0 || ! $payment->plan_id) {
                return 0;
            }

            if (Plan::whereKey($payment->plan_id)->value('billing_period') === 'year') {
                return 0;
            }

            $credits = \App\Models\PublicationCredit::where('payment_id', $payment->id)->get();

            return $credits->isNotEmpty() && $credits->every(fn ($c) => (int) $c->used === 0 && (int) $c->total > 0) ? $payment->refundable() : 0;
        }

        // Пакет, из которого часть уже использована: возврат только по заявлению (с показом суммы), не по кнопке
        if ($payment->purpose === 'plan' && $this->packPartialRefund($payment)) {
            return 0;
        }

        return min($payment->refundable(), app(FinanceService::class)->unusedOf($payment)['kopecks']);
    }

    /** Полная стоимость одной вакансии сейчас (тариф «1 вакансия»); от неё считается удержание за использованные вакансии пакета. */
    public function singlePrice(): int
    {
        return app(FinanceService::class)->singlePrice();
    }

    /**
     * Возможная сумма возврата за пакет вакансий, из которого уже использована часть публикаций.
     * Использованные вакансии оцениваются так: полные пакеты (5, 10) по цене пакета, остальные по полной цене одной вакансии (4 использовано — 4 × полная цена):
     * возврат = оплачено (за вычетом уже возвращённого) − стоимость использованных вакансий (5 и 10 — по цене пакета, остальные по полной цене одной), но не меньше нуля.
     * null — расчёт не применим (не пакет, пакет не начат или он единая услуга по старым условиям).
     *
     * @return array{paid:int, used:int, unused:int, single:int, deduct:int, amount:int}|null
     */
    public function packPartialRefund(Payment $payment): ?array
    {
        if ($payment->purpose !== 'plan' || ! in_array($payment->status, ['paid', 'partially_refunded'], true)) {
            return null;
        }

        $meta = (array) $payment->meta;

        if ((int) ($meta['pack_terms'] ?? 1) < 2 || (int) ($meta['qty'] ?? 1) < 2) {
            return null;
        }

        $credits = \App\Models\PublicationCredit::where('payment_id', $payment->id)->get();
        $used = (int) $credits->sum('used');

        if ($used < 1) {
            return null; // пакет не начат: возвращается полностью кнопкой
        }

        $unused = (int) $credits->filter(fn ($c) => ! $c->expires_at || $c->expires_at->gt(now()))->sum(fn ($c) => max(0, (int) $c->total - (int) $c->used));
        $single = $this->singlePrice();
        $paid = max(0, (int) $payment->amount_kopecks - (int) $payment->refunded_kopecks);
        $value = app(FinanceService::class)->usedValue($used);
        $deduct = $value['amount'];

        return ['paid' => $paid, 'used' => $used, 'unused' => $unused, 'single' => $single, 'deduct' => $deduct, 'parts' => $value['parts'],
            'amount' => $unused > 0 ? min($paid, max(0, $paid - $deduct)) : 0];
    }

    /** Можно ли вернуть платёж (или его неиспользованную часть) сразу по кнопке. */
    public function isSelfRefundable(Payment $payment): bool
    {
        return $this->selfRefundAmount($payment) > 0;
    }

    /**
     * Возврат по кнопке в кабинете: без заявления и без участия администратора.
     * Подписка завершается (автопродление отключается); у пакета снимаются неиспользованные публикации или дни.
     * Администратору приходит уведомление в финансах.
     */
    public function selfRefund(Payment $payment, Company $company): Refund
    {
        $amount = $payment->company_id === $company->id ? $this->selfRefundAmount($payment) : 0;

        if ($amount < 1) {
            throw new DomainException('Этот платёж нельзя вернуть автоматически: услуга уже использована или возврат оформлен.');
        }

        $what = match ($payment->purpose) {
            'plan' => 'пакет вакансий: возврат неиспользованных публикаций',
            'boost' => 'продвижение: возврат неиспользованных дней',
            default => 'подписка не использована',
        };

        $refund = $this->refund($payment, $amount, 'Возврат по кнопке в кабинете: '.$what, null, true);
        // Вручную возвращать не нужно, если деньги ушли через Robokassa (или оплата была тестовой)
        $auto = \App\Models\GatewayRefund::where('refund_type', 'refund')->where('refund_id', (string) $refund->id)->exists();
        $this->adminNotes->refundedBySelf($company, $payment->refresh(), ! $auto && config('services.payments.driver') !== 'fake', $amount);

        return $refund;
    }

    /** Заявка на возврат из кабинета (годовая подписка и прочие случаи): решает администратор, срок ответа — 10 дней. */
    public function requestRefund(Payment $payment, Company $company, string $reason): \App\Models\RefundRequest
    {
        if ($payment->company_id !== $company->id || $payment->refundable() < 1) {
            throw new DomainException('По этому платежу возврат оформить нельзя.');
        }

        if (\App\Models\RefundRequest::where('payment_id', $payment->id)->where('status', 'pending')->exists()) {
            throw new DomainException('Заявка по этому платежу уже подана и рассматривается.');
        }

        $offer = $this->packPartialRefund($payment);
        $request = \App\Models\RefundRequest::create([
            'company_id' => $company->id, 'payment_id' => $payment->id, 'reason' => mb_substr(trim($reason), 0, 1000) ?: null,
            'offer_kopecks' => $offer['amount'] ?? null, 'offer_calc' => $offer,
        ]);
        $this->adminNotes->refundRequested($company, $payment, $request);

        return $request;
    }

    /** Решение администратора по заявке. Одобрение — полный возврат остатка с отзывом неиспользованных услуг. */
    public function decideRefund(\App\Models\RefundRequest $request, User $admin, bool $approve, ?string $note = null): void
    {
        if ($request->status !== 'pending') {
            throw new DomainException('Заявка уже рассмотрена.');
        }

        $payment = Payment::with('company')->findOrFail($request->payment_id);

        if ($approve) {
            // Пакет, из которого часть уже использована: возвращаем рассчитанную сумму (оплачено минус использованное по полной цене)
            $offer = $this->packPartialRefund($payment);
            $amount = $offer ? $offer['amount'] : $payment->refundable();

            if ($amount < 1) {
                throw new DomainException('По условиям возвращать нечего: использованные вакансии покрывают всю оплату. Откажите в заявке с пояснением.');
            }

            $this->refund($payment, $amount, 'По заявлению компании'.($offer ? ' (пакет: оплачено минус использованные вакансии по полной цене)' : '').($note ? ': '.$note : ''), $admin, true);
        }

        $request->update(['status' => $approve ? 'approved' : 'rejected', 'admin_note' => $note, 'decided_by' => $admin->id, 'decided_at' => now()]);
        app(NotificationService::class)->refundRequestDecided($payment->company, $payment, $approve, $note);
    }

    /** Отзыв оплаченного: публикации, подписка или приоритет, купленные этим платежом. */
    private function revokeServices(Payment $payment): void
    {
        if (in_array($payment->purpose, ['plan', 'subscription'], true)) {
            $credits = \App\Models\PublicationCredit::where('payment_id', $payment->id)->get();

            foreach ($credits as $credit) {
                $credit->update(['total' => $credit->used]); // использованные остаются, неиспользованные снимаются
            }

            if ($payment->purpose === 'subscription') {
                $subIds = $credits->pluck('subscription_id')->filter()->unique();

                // Годовая подписка: снимаем и порции, которые выдавались позже в рамках этого же года
                if ($payment->plan_id && Plan::whereKey($payment->plan_id)->value('billing_period') === 'year') {
                    foreach (\App\Models\PublicationCredit::whereIn('subscription_id', $subIds)->get() as $c) {
                        $c->update(['total' => $c->used]);
                    }
                }

                Subscription::whereIn('id', $subIds)->whereIn('status', ['active', 'canceled'])
                    ->update(['status' => 'expired', 'auto_renew' => false]);
            }

            return;
        }

        if ($payment->purpose === 'boost') {
            // Неприменённые сутки из купленного пакета снимаются; уже применённые остаются
            foreach (\App\Models\PriorityCredit::where('payment_id', $payment->id)->get() as $credit) {
                $credit->update(['total_days' => $credit->used_days]);
            }
        }
    }
}
