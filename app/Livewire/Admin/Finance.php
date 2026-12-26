<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Livewire\Concerns\UsesPager;
use App\Models\Payment;
use App\Services\BillingService;
use App\Services\FinanceService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Финансы')]
class Finance extends Component
{
    use UsesPager, RequiresAdmin, Flashes;

    #[Url]
    public string $period = 'month';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $kind = 'all';

    #[Url]
    public string $search = '';

    #[Url]
    public string $purpose = 'all';

    #[Url]
    public string $status = 'all';

    public ?string $refundId = null;
    public string $refundSource = 'company';
    public string $refundOrigin = 'ledger'; // откуда нажали «Вернуть»: ledger (журнал операций) или disputed (спорные суммы)
    public string $refundType = 'full'; // full | partial
    public string $refundAmount = '';
    public string $refundReason = '';
    public bool $refundRevoke = true;

    protected function scrollsOnFlash(): bool
    {
        return true;
    }

    public function updatedPeriod(): void
    {
        $this->resetPage();
    }

    public function updatedFrom(): void
    {
        $this->resetPage();
    }

    public function updatedTo(): void
    {
        $this->resetPage();
    }

    public function updatedKind(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPurpose(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    /** Брошенную (неоплаченную) операцию можно закрыть вручную: она получит статус «Отменён». Оплаченные отменять нельзя, для них есть возврат. */
    public function cancelPending(string $id, string $source = 'company'): void
    {
        $payment = $source === 'executor' ? \App\Models\ExecutorPayment::findOrFail($id) : Payment::findOrFail($id);

        if ($payment->status !== 'pending') {
            $this->fail('Отменить можно только операцию в статусе «Ожидает оплаты».');
            return;
        }

        $payment->update(['status' => 'failed']);
        $this->ok('Операция №'.($payment->number ?? $payment->id).' отменена.');
    }

    public function startRefund(string $id, string $source = 'company', ?int $kopecks = null): void
    {
        $this->refundSource = $source === 'executor' ? 'executor' : 'company';
        $payment = $this->refundSource === 'executor' ? \App\Models\ExecutorPayment::findOrFail($id) : Payment::findOrFail($id);

        $this->refundId = $payment->id;
        $this->refundOrigin = $kopecks !== null ? 'disputed' : 'ledger';
        $partial = $kopecks !== null && $kopecks > 0 && $kopecks < $payment->refundable();
        $this->refundType = $partial ? 'partial' : 'full';
        $this->refundAmount = $this->rubles($partial ? $kopecks : $payment->refundable());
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
        $payment = $this->refundSource === 'executor' ? \App\Models\ExecutorPayment::find($this->refundId) : Payment::find($this->refundId);

        if ($this->refundType === 'full') {
            $this->refundAmount = $payment ? $this->rubles($payment->refundable()) : '';
            $this->refundRevoke = true;
        } else {
            $this->refundAmount = '';
            $this->refundRevoke = false;
        }

        $this->resetErrorBag();
    }

    public function submitRefund(BillingService $billing, \App\Services\ExecutorBillingService $executorBilling): void
    {
        $this->validate([
            'refundType' => 'required|in:full,partial',
            'refundAmount' => ['required_if:refundType,partial', 'nullable', 'regex:/^\d+([.,]\d{1,2})?$/'],
            'refundReason' => 'required|string|min:3|max:500',
        ]);

        $executor = $this->refundSource === 'executor';
        $payment = $executor ? \App\Models\ExecutorPayment::findOrFail($this->refundId) : Payment::findOrFail($this->refundId);

        $kopecks = $this->refundType === 'full'
            ? $payment->refundable()
            : (int) round(((float) str_replace(',', '.', $this->refundAmount)) * 100);

        try {
            ($executor ? $executorBilling : $billing)->refund($payment, $kopecks, trim($this->refundReason), auth()->user(), $this->refundRevoke);
        } catch (DomainException $e) {
            $this->addError('refundAmount', $e->getMessage());
            return;
        }

        $this->refundId = null;
        $this->ok('Возврат оформлен: '.\App\Support\Money::format($kopecks).'. '.($executor ? 'Исполнитель' : 'Компания').' получил'.($executor ? '' : 'а').' уведомление.');
    }

    private function rubles(int $kopecks): string
    {
        return $kopecks % 100 ? number_format($kopecks / 100, 2, ',', '') : (string) intdiv($kopecks, 100);
    }

    public ?string $rejectRequestId = null;
    public string $requestNote = '';

    public function approveRequest(string $id, BillingService $billing): void
    {
        try {
            $billing->decideRefund(\App\Models\RefundRequest::findOrFail($id), auth()->user(), true);
            $this->ok('Возврат оформлен, компания уведомлена. Если оплата не тестовая, переведите деньги в кабинете платёжной системы и аннулируйте чек.');
        } catch (DomainException $e) {
            $this->fail($e->getMessage());
        }
    }

    public function startRejectRequest(string $id): void
    {
        $this->rejectRequestId = $id;
        $this->requestNote = '';
        $this->resetErrorBag();
    }

    public function rejectRequest(BillingService $billing): void
    {
        $this->validate(['requestNote' => 'required|string|min:3|max:500'], [], ['requestNote' => 'причина отказа']);

        try {
            $billing->decideRefund(\App\Models\RefundRequest::findOrFail($this->rejectRequestId), auth()->user(), false, $this->requestNote);
            $this->rejectRequestId = null;
            $this->ok('Отказ отправлен компании.');
        } catch (DomainException $e) {
            $this->fail($e->getMessage());
        }
    }

    /** Администратор признаёт неиспользованную месячную подписку доходом (клиент не требует возврата). */
    public function clearDispute(string $id, FinanceService $finance): void
    {
        $payment = Payment::findOrFail($id);

        if (! $finance->disputedMonthly($payment->company_id)->contains('id', $payment->id)) {
            $this->fail('Этот платёж уже не числится спорным.');
            return;
        }

        $payment->forceFill(['dispute_cleared_at' => now()])->save();
        \App\Models\AccessLog::record('admin.finance', null, 'payment', $payment->id, ['action' => 'dispute_cleared']);
        $this->ok('Платёж признан доходом.');
    }

    /** Платежи уничтоженных аккаунтов из журнала уничтожения (без имени и почты), по дате оплаты в периоде. */
    private function destroyedPayments($from, $to): \Illuminate\Support\Collection
    {
        return \Illuminate\Support\Facades\DB::table('destroyed_accounts')->orderByDesc('destroyed_at')->limit(300)->get(['payments', 'destroyed_at'])
            ->flatMap(fn ($d) => collect(json_decode($d->payments ?: '[]', true) ?: [])->map(fn ($p) => $p + ['destroyed_at' => $d->destroyed_at]))
            ->filter(fn ($p) => ! empty($p['paid_at']) && (! $from || $p['paid_at'] >= $from->toDateTimeString()) && (! $to || $p['paid_at'] <= $to->toDateTimeString()))
            ->sortByDesc('paid_at')->take(50)->values();
    }

    public function render(FinanceService $finance)
    {
        $period = array_key_exists($this->period, FinanceService::PERIODS) ? $this->period : 'month';
        $kind = in_array($this->kind, ['all', 'purchases', 'refunds', 'unpaid'], true) ? $this->kind : 'all';
        $from = $finance->periodStart($period);
        $to = null;

        $this->resetErrorBag(['from', 'to']);
        if ($period === 'custom') {
            $v = Validator::make(['from' => $this->from, 'to' => $this->to], [
                'from' => 'required|date_format:Y-m-d',
                'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            ], [
                'from.required' => 'Укажите начало периода.',
                'from.date_format' => 'Начало периода указано неверно.',
                'to.required' => 'Укажите конец периода.',
                'to.date_format' => 'Конец периода указан неверно.',
                'to.after_or_equal' => 'Конец периода не может быть раньше начала.',
            ]);

            if ($v->fails()) {
                $this->setErrorBag($v->errors());
            } else {
                $from = Carbon::createFromFormat('Y-m-d', $this->from)->startOfDay();
                $to = Carbon::createFromFormat('Y-m-d', $this->to)->endOfDay();
            }
        }

        return view('livewire.admin.finance', [
            'totals' => $finance->totals($from, $to),
            'forecast' => $finance->forecast(),
            'reconcile' => $finance->reconcile(),
            'refundRequests' => \App\Models\RefundRequest::with(['payment', 'company:id,name,inn,user_id'])->where('status', 'pending')->oldest()->get(),
            'disputed' => $finance->disputedItems()->each(fn ($i) => $i['payment']->loadMissing('company:id,name,inn,user_id')),
            'ledger' => $finance->ledger($kind, $from, $this->search, 15, $to, $this->purpose, $this->status),
            'periods' => FinanceService::PERIODS,
            'executorPayments' => \App\Models\ExecutorPayment::with(['profile', 'service'])->whereIn('status', ['paid', 'partially_refunded', 'refunded'])->whereNotNull('paid_at')
                ->when($from, fn ($q) => $q->where('paid_at', '>=', $from))->when($to, fn ($q) => $q->where('paid_at', '<=', $to))
                ->latest('paid_at')->limit(30)->get(),
            'refundPayment' => $this->refundId ? ($this->refundSource === 'executor' ? \App\Models\ExecutorPayment::with('profile')->find($this->refundId) : Payment::with('company')->find($this->refundId)) : null,
            'refundSource' => $this->refundSource,
            'destroyedPayments' => $this->destroyedPayments($from, $to),
        ]);
    }
}
