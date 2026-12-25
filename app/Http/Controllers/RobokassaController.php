<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\RobokassaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RobokassaController extends Controller
{
    public function __construct(private RobokassaService $robokassa) {}

    /** Страница с автосабмитом формы на Robokassa */
    public function redirect(Request $request, Payment $payment)
    {
        abort_unless($payment->user_id === $request->user()->id, 403);

        if ($payment->status === 'paid') {
            return redirect()->route('listings.mine')->with('status', 'Этот счёт уже оплачен.');
        }

        return view('payments.redirect', [
            'action' => config('services.robokassa.url'),
            'fields' => $this->robokassa->paymentFields($payment),
            'payment' => $payment,
        ]);
    }

    /** ResultURL — серверное уведомление об оплате. Единственное место, где платёж зачисляется. */
    public function result(Request $request)
    {
        $data = $request->all();

        if (! $this->robokassa->checkResultSignature($data)) {
            Log::warning('Robokassa: bad signature', $data);

            return response('bad sign', 400);
        }

        $payment = Payment::find((int) $request->input('InvId'));
        if (! $payment) {
            return response('unknown invoice', 404);
        }

        if ($this->compareSums($request->input('OutSum'), $payment->amount) !== 0) {
            Log::warning('Robokassa: sum mismatch', ['payment' => $payment->id, 'got' => $request->input('OutSum')]);

            return response('bad sum', 400);
        }

        $payment->markPaid($data);

        return response('OK'.$payment->id, 200)->header('Content-Type', 'text/plain');
    }

    /** SuccessURL — пользователь вернулся после оплаты. Только показываем статус. */
    public function success(Request $request)
    {
        $payment = Payment::with('listing')->find((int) $request->input('InvId'));
        $valid = $payment && $this->robokassa->checkSuccessSignature($request->all());

        return view('payments.status', [
            'ok' => $valid,
            'payment' => $payment,
            'paid' => $payment?->fresh()->status === 'paid',
        ]);
    }

    public function fail(Request $request)
    {
        $payment = Payment::with('listing')->find((int) $request->input('InvId'));
        if ($payment && $payment->status === 'pending') {
            $payment->update(['status' => 'failed']);
        }

        return view('payments.status', ['ok' => false, 'payment' => $payment, 'paid' => false]);
    }

    /** Сравнение сумм без проблем с float: "299.000000" == 299.00 */
    private function compareSums($a, $b): int
    {
        return (int) round((float) $a * 100) <=> (int) round((float) $b * 100);
    }
}
