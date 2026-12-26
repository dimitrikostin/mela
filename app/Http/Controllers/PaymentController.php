<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\BillingService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    private function own(Request $request, Payment $payment): Payment
    {
        abort_unless($payment->company_id === $request->user()->company->id, 404);
        abort_unless(config('services.payments.driver') === 'fake', 404);

        return $payment;
    }

    public function fake(Request $request, Payment $payment)
    {
        $this->own($request, $payment);
        abort_unless($payment->status === 'pending', 404);

        return view('cabinet.payment-fake', compact('payment'));
    }

    public function confirm(Request $request, Payment $payment, BillingService $billing)
    {
        $this->own($request, $payment);
        $billing->fulfill($payment);

        return redirect(\App\Support\LegacyRoute::url('cabinet.billing'))->with('status', 'Оплата прошла успешно (тестовый режим).');
    }

    public function cancel(Request $request, Payment $payment)
    {
        $this->own($request, $payment);

        if ($payment->status === 'pending') {
            $payment->update(['status' => 'failed']);
        }

        return redirect(\App\Support\LegacyRoute::url('cabinet.billing'))->with('error', 'Платёж отменён.');
    }
}
