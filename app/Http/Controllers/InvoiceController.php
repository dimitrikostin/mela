<?php

namespace App\Http\Controllers;

use App\Models\ExecutorPayment;
use App\Models\Payment;
use App\Services\FinanceService;
use App\Services\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/** PDF: инвойсы и потранзакционный отчёт. */
class InvoiceController extends Controller
{
    private const LEDGER_LIMIT = 3000;
    private const BULK_LIMIT = 300;

    /** Инвойс своего платежа (кабинет компании). */
    public function mine(Request $request, Payment $payment, InvoiceService $invoices)
    {
        abort_unless($payment->company_id === $request->user()->company?->id, 404);
        abort_if(in_array($payment->status, ['pending', 'failed'], true), 404);

        return $this->single($payment, $invoices);
    }

    /** Инвойс любого платежа (админ). */
    public function show(Payment $payment, InvoiceService $invoices)
    {
        return $this->single($payment, $invoices);
    }

    /** Инвойс своей оплаты (кабинет исполнителя). */
    public function mineExecutor(Request $request, ExecutorPayment $payment, InvoiceService $invoices)
    {
        abort_unless($payment->user_id === $request->user()->id, 404);
        abort_if(in_array($payment->status, ['pending', 'failed'], true), 404);

        return $this->single($payment, $invoices);
    }

    /** Инвойс оплаты исполнителя (админ). */
    public function showExecutor(ExecutorPayment $payment, InvoiceService $invoices)
    {
        return $this->single($payment, $invoices);
    }

    private function single(Payment|ExecutorPayment $payment, InvoiceService $invoices)
    {
        $data = $invoices->data($payment);

        return Pdf::loadView('pdf.invoice', $data)->setPaper('a4')
            ->download('invoice-'.$data['number'].'.pdf');
    }

    /** Все инвойсы оплаченных покупок за период, каждый на отдельной странице. */
    public function bulk(Request $request, FinanceService $finance, InvoiceService $invoices)
    {
        [$from, $to] = $this->range($request, $finance);

        $payments = Payment::with('company.user', 'company.type')
            ->whereIn('status', ['paid', 'partially_refunded', 'refunded'])
            ->when($from, fn ($q) => $q->where('paid_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('paid_at', '<=', $to))
            ->when(trim((string) $request->query('search')) !== '', function ($q) use ($request) {
                $s = trim((string) $request->query('search'));
                $q->whereHas('company', fn ($c) => $c->where('name', 'ilike', "%{$s}%")->orWhere('inn', 'like', "{$s}%"));
            })
            ->orderBy('paid_at')
            ->limit(self::BULK_LIMIT + 1)
            ->get();

        // Оплаты исполнителей: тот же период и поиск (по названию или ИНН профиля)
        $executorPayments = ExecutorPayment::with('profile.user', 'service')
            ->whereIn('status', ['paid', 'partially_refunded', 'refunded'])
            ->when($from, fn ($q) => $q->where('paid_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('paid_at', '<=', $to))
            ->when(trim((string) $request->query('search')) !== '', function ($q) use ($request) {
                $s = trim((string) $request->query('search'));
                $q->whereHas('profile', fn ($c) => $c->where('display_name', 'ilike', "%{$s}%")->orWhere('inn', 'like', "{$s}%"));
            })
            ->orderBy('paid_at')
            ->limit(self::BULK_LIMIT + 1)
            ->get();

        $all = $payments->concat($executorPayments)->sortBy(fn ($p) => $p->paid_at)->values();

        abort_if($all->isEmpty(), 404, 'За выбранный период нет оплаченных операций.');
        abort_if($all->count() > self::BULK_LIMIT, 422, 'Слишком много инвойсов за раз (больше '.self::BULK_LIMIT.'). Сузьте период.');

        return Pdf::loadView('pdf.invoices', ['invoices' => $all->map(fn ($p) => $invoices->data($p))->all()])
            ->setPaper('a4')->download('invoices-'.now()->format('Ymd-His').'.pdf');
    }

    /** Потранзакционный отчёт за период. */
    public function ledger(Request $request, FinanceService $finance)
    {
        [$from, $to] = $this->range($request, $finance);
        \App\Models\AccessLog::record('admin.export', null, 'finance_ledger', null, ['from' => (string) $from, 'to' => (string) $to]);
        $kind = in_array($request->query('kind'), ['all', 'purchases', 'refunds', 'unpaid'], true) ? $request->query('kind') : 'all';
        $search = trim((string) $request->query('search', ''));

        $purpose = (string) $request->query('purpose', 'all');
        $status = (string) $request->query('status', 'all');

        $rows = $finance->ledger($kind, $from, $search, null, $to, $purpose, $status);
        $truncated = $rows->count() > self::LEDGER_LIMIT;

        $period = array_key_exists($request->query('period'), FinanceService::PERIODS) ? $request->query('period') : 'month';
        $periodLabel = $period === 'custom'
            ? $from->format('d.m.Y').' — '.$to->format('d.m.Y')
            : FinanceService::PERIODS[$period].($from ? ' (с '.$from->format('d.m.Y').')' : '');

        return Pdf::loadView('pdf.ledger', [
            'rows' => $rows->take(self::LEDGER_LIMIT),
            'allRows' => $rows,
            'truncated' => $truncated,
            'totals' => $finance->totals($from, $to),
            'kind' => $kind,
            'search' => $search,
            'purpose' => $purpose,
            'status' => $status,
            'periodLabel' => $periodLabel,
        ])->setPaper('a4', 'landscape')->download('operations-'.now()->format('Ymd-His').'.pdf');
    }

    /** @return array{0:?\Carbon\Carbon,1:?\Carbon\Carbon} */
    private function range(Request $request, FinanceService $finance): array
    {
        try {
            return $finance->range((string) $request->query('period', 'month'), (string) $request->query('from', ''), (string) $request->query('to', ''));
        } catch (\InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }
    }
}
