<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Livewire\Concerns\OpensRow;
use App\Livewire\Concerns\UsesPager;
use App\Models\Company;
use App\Services\ModerationService;
use DomainException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Компании')]
class Companies extends Component
{
    use UsesPager, RequiresAdmin, Flashes, OpensRow;

    #[Url]
    public string $status = 'pending';

    #[Url]
    public string $search = '';

    public ?string $reasonId = null;
    public string $reasonMode = 'reject'; // reject — отклонить заявку, block — заблокировать подтверждённую, logo — удалить логотип
    public string $note = '';
    public ?string $revertChangeId = null; // правка профиля, у которой откатываем поля
    public string $revertField = 'all';    // имя поля или all

    /** Поля правок профиля по категориям. */
    public const CHANGE_GROUPS = [
        'Профиль' => ['description', 'website', 'founded_year'],
        'Адрес' => ['city', 'address'],
        'Контакты' => ['phone', 'contact_email'],
    ];

    /** Оставить поле как изменила компания (правка просмотрена). */
    public function acceptField(string $changeId, string $field): void
    {
        $item = \App\Models\CompanyProfileChange::whereNull('reviewed_at')->findOrFail($changeId);
        $this->dropFields($item, [$field], 'accept');
        $this->ok('Принято.');
    }

    public function acceptAllChanges(string $changeId): void
    {
        $item = \App\Models\CompanyProfileChange::whereNull('reviewed_at')->findOrFail($changeId);
        $this->dropFields($item, array_keys((array) $item->changes), 'accept');
        $this->ok('Все правки приняты.');
    }

    public function startRevertChange(string $changeId, string $field = 'all'): void
    {
        $item = \App\Models\CompanyProfileChange::whereNull('reviewed_at')->findOrFail($changeId);
        $this->revertChangeId = $changeId;
        $this->revertField = $field;
        $this->openReason($item->company_id, 'revert');
    }

    /** Убирает поля из правки; когда полей не осталось, правка считается просмотренной. */
    private function dropFields(\App\Models\CompanyProfileChange $item, array $fields, string $how, ?string $reason = null): void
    {
        $left = (array) $item->changes;
        $restore = [];

        foreach ($fields as $f) {
            if ($how === 'revert' && array_key_exists($f, \App\Models\CompanyProfileChange::LABELS)) {
                $old = $left[$f]['old'] ?? null;
                $restore[$f] = $old === '' ? null : $old;
            }
            unset($left[$f]);
        }

        if ($restore) {
            $item->company->update($restore);
        }

        $item->changes = $left;
        if (! $left) {
            $item->reviewed_at = now();
            $item->reviewed_by = auth()->id();
        }
        $item->save();

        app(ModerationService::class)->audit(auth()->user(), $how === 'revert' ? 'company.profile_revert' : 'company.profile_accept', 'company', $item->company_id, ['fields' => $fields] + ($reason ? ['note' => $reason] : []));

        if ($how === 'accept') {
            app(\App\Services\NotificationService::class)->profileChangesAccepted($item->company, $fields);
        }

        if ($how === 'revert') {
            app(\App\Services\NotificationService::class)->notify($item->company, 'warning', 'Правка данных компании отклонена',
                'Мы вернули прежние значения: '.collect(array_keys($restore))->map(fn ($f) => \App\Models\CompanyProfileChange::LABELS[$f] ?? $f)->implode(', ').'. Причина: '.$reason, route('cabinet.company', [], false));
        }
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function approveLogo(string $id): void
    {
        Company::findOrFail($id)->update(['logo_pending' => false]);
        $this->closeRow();
        $this->ok('Логотип принят, он показывается на сайте.');
    }

    public function startRemoveLogo(string $id): void
    {
        $this->openReason($id, 'logo');
    }

    /** Начисляет компании одну бесплатную публикацию, если бесплатных на балансе нет. */
    public function grantFree(string $id, \App\Services\CreditService $credits): void
    {
        $company = Company::findOrFail($id);

        if ($credits->freeAvailable($company) >= 1) {
            $this->closeRow();
            $this->fail('У компании уже есть бесплатная публикация, начислять не нужно.');
            return;
        }

        $credits->grant($company, 'free', 1, now()->addMonths((int) config('slonj.free_expire_months', 12)));
        $company->forceFill(['free_refill_month' => now()->format('Y-m')])->save();
        $this->closeRow();
        $this->ok('Начислена 1 бесплатная публикация: «'.$company->name.'».');
    }

    /** Открывает чат поддержки с компанией (создаёт, если его ещё нет). */
    public function write(string $id)
    {
        $thread = \App\Models\SupportThread::firstOrCreate(['company_id' => Company::findOrFail($id)->id], ['kind' => 'company']);

        return redirect()->route('admin.support', ['thread' => $thread->id]);
    }

    public function approve(string $id, ModerationService $mod): void
    {
        try {
            $mod->approveCompany(Company::with('user')->findOrFail($id), auth()->user());
            $this->closeRow();
        $this->ok('Компания подтверждена, бесплатные публикации выданы.');
        } catch (DomainException $e) {
            $this->closeRow();
            $this->fail($e->getMessage());
        }
    }

    public function unblock(string $id, ModerationService $mod): void
    {
        $company = Company::findOrFail($id);

        if ($company->verification_status !== 'blocked') {
            return;
        }

        $resumed = $mod->unblockCompany($company, auth()->user());
        $this->closeRow();
        $this->ok('Блокировка снята.'.($resumed ? " Возобновлено вакансий: {$resumed}." : ''));
    }

    public function startReject(string $id): void
    {
        $this->openReason($id, 'reject');
    }

    public function startBlock(string $id): void
    {
        $this->openReason($id, 'block');
    }

    private function openReason(string $id, string $mode): void
    {
        $this->reasonId = $id;
        $this->reasonMode = $mode;
        $this->note = '';
        $this->resetErrorBag();
    }

    public function cancelReason(): void
    {
        $this->reasonId = null;
    }

    public function submitReason(ModerationService $mod): void
    {
        $this->validate(['note' => 'required|string|min:3|max:1000']);

        $company = Company::findOrFail($this->reasonId);

        if ($this->reasonMode === 'revert') {
            $item = \App\Models\CompanyProfileChange::whereNull('reviewed_at')->findOrFail($this->revertChangeId);
            $fields = $this->revertField === 'all' ? array_keys((array) $item->changes) : [$this->revertField];
            $this->dropFields($item, $fields, 'revert', trim($this->note));
            $this->reasonId = null;
            $this->ok('Правки откатены, компания получила уведомление с причиной.');
            return;
        }

        if ($this->reasonMode === 'logo') {
            app(\App\Services\ExecutorPhotoService::class)->delete($company->logo_path);
            $company->update(['logo_path' => null, 'logo_pending' => false]);
            $mod->audit(auth()->user(), 'company.logo_remove', 'company', $company->id, ['note' => $this->note]);
            app(\App\Services\NotificationService::class)->logoRemoved($company, $this->note);
            $this->closeRow();
            $this->ok('Логотип удалён, компания уведомлена.');
            $this->reasonId = null;
            return;
        }

        if ($this->reasonMode === 'block') {
            if (! $company->isApproved()) {
                $this->closeRow();
            $this->fail('Заблокировать можно только подтверждённую компанию.');
                $this->reasonId = null;
                return;
            }

            $n = $mod->blockCompany($company, auth()->user(), $this->note);
            $this->closeRow();
        $this->ok('Компания заблокирована.'.($n ? " Приостановлено вакансий: {$n}." : ''));
        } else {
            $mod->rejectCompany($company, auth()->user(), $this->note);
            $this->closeRow();
        $this->ok('Заявка компании отклонена.');
        }

        $this->reasonId = null;
    }

    public ?string $refundId = null;
    public string $refundType = 'full'; // full | partial
    public string $refundAmount = '';
    public string $refundReason = '';
    public bool $refundRevoke = true;

    public function startRefund(string $id): void
    {
        $payment = \App\Models\Payment::findOrFail($id);
        $this->refundId = $payment->id;
        $this->refundType = 'full';
        $this->refundAmount = $this->rubles($payment->refundable());
        $this->refundReason = '';
        $this->refundRevoke = true;
        $this->resetErrorBag();
    }

    public function cancelRefund(): void
    {
        $this->refundId = null;
    }

    public function updatedRefundType(): void
    {
        $payment = \App\Models\Payment::find($this->refundId);
        $full = $this->refundType === 'full';
        $this->refundAmount = $full && $payment ? $this->rubles($payment->refundable()) : '';
        $this->refundRevoke = $full;
        $this->resetErrorBag();
    }

    public function submitRefund(\App\Services\BillingService $billing): void
    {
        $this->validate([
            'refundType' => 'required|in:full,partial',
            'refundAmount' => ['required_if:refundType,partial', 'nullable', 'regex:/^\d+([.,]\d{1,2})?$/'],
            'refundReason' => 'required|string|min:3|max:500',
        ]);

        $payment = \App\Models\Payment::findOrFail($this->refundId);
        $kopecks = $this->refundType === 'full'
            ? $payment->refundable()
            : (int) round(((float) str_replace(',', '.', $this->refundAmount)) * 100);

        try {
            $billing->refund($payment, $kopecks, trim($this->refundReason), auth()->user(), $this->refundRevoke);
        } catch (DomainException $e) {
            $this->addError('refundAmount', $e->getMessage());
            return;
        }

        $this->refundId = null;
        $this->ok('Возврат оформлен: '.\App\Support\Money::format($kopecks).'. Компания получила уведомление.');
    }

    private function rubles(int $kopecks): string
    {
        return $kopecks % 100 ? number_format($kopecks / 100, 2, ',', '') : (string) intdiv($kopecks, 100);
    }

    /** Куплено / использовано публикаций и платежи компании — для разбора возвратов. */
    private function usageOf(Company $c): array
    {
        $bySource = \App\Models\PublicationCredit::where('company_id', $c->id)
            ->selectRaw('source, sum(total) as total, sum(used) as used')->groupBy('source')->get()->keyBy('source');

        $payments = \App\Models\Payment::where('company_id', $c->id)->whereNotNull('paid_at')
            ->whereIn('status', ['paid', 'partially_refunded', 'refunded'])->latest('paid_at')->limit(30)->get();
        $packs = app(\App\Services\FinanceService::class)->packStates($payments);

        $creditsByPayment = \App\Models\PublicationCredit::whereIn('payment_id', $payments->pluck('id'))
            ->selectRaw('payment_id, sum(total) as total, sum(used) as used')->groupBy('payment_id')->get()->keyBy('payment_id');

        return [
            'sources' => $bySource,
            'paidTotal' => (int) $bySource->except('free')->sum('total'),
            'paidUsed' => (int) $bySource->except('free')->sum('used'),
            'freeTotal' => (int) ($bySource['free']->total ?? 0),
            'freeUsed' => (int) ($bySource['free']->used ?? 0),
            'payments' => $payments,
            'packs' => $packs,
            'byPayment' => $creditsByPayment,
            'spent' => (int) $payments->sum('amount_kopecks'),
            'refunded' => (int) $payments->sum('refunded_kopecks'),
        ];
    }

    public function render()
    {
        $q = Company::with(['user', 'type', 'industry'])->withCount('vacancies')
            ->withSum(['credits as free_total' => fn ($q) => $q->where('source', 'free')], 'total')
            ->withSum(['credits as free_used' => fn ($q) => $q->where('source', 'free')], 'used');

        if (in_array($this->status, ['draft', 'pending', 'approved', 'rejected', 'blocked'], true)) {
            $q->where('verification_status', $this->status);
        } elseif ($this->status === 'changes') {
            // Подтверждённые компании с правками профиля, которые ещё не просмотрены
            $q->whereIn('id', \App\Models\CompanyProfileChange::whereNull('reviewed_at')->select('company_id'));
        }

        $s = trim($this->search);
        if ($s !== '') {
            $like = '%'.addcslashes($s, '%_\\').'%';
            $q->where(fn ($w) => $w->where('name', 'ilike', $like)
                ->orWhere('inn', 'like', addcslashes($s, '%_\\').'%')
                ->orWhere('contact_email', 'ilike', $like)
                ->orWhereHas('user', fn ($u) => $u->where('email', 'ilike', $like)));
        }

        $page = $q->latest('id')->paginate(10);
        $credits = app(\App\Services\CreditService::class);
        $subs = [];
        $freeNow = [];
        foreach ($page as $c) {
            $subs[$c->id] = $c->activeSubscription();
            $freeNow[$c->id] = $credits->freeAvailable($c);
        }

        $usage = $this->openId ? $this->usageOf(Company::findOrFail($this->openId)) : null;
        $refundPayment = $this->refundId ? \App\Models\Payment::find($this->refundId) : null;

        return view('livewire.admin.companies', ['changesCount' => \App\Models\CompanyProfileChange::whereNull('reviewed_at')->distinct()->count('company_id'), 'companies' => $page, 'subs' => $subs, 'freeNow' => $freeNow, 'usage' => $usage, 'refundPayment' => $refundPayment]);
    }
}
