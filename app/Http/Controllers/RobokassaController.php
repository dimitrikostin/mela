<?php

namespace App\Http\Controllers;

use App\Models\ExecutorPayment;
use App\Models\GatewayPayment;
use App\Models\Payment;
use App\Payments\GatewayService;
use App\Payments\Robokassa;
use App\Support\PaymentDriver;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RobokassaController extends Controller
{
    public function __construct(private GatewayService $gateway) {}

    /** Платёж сайта текущего пользователя: c — компания, e — исполнитель. */
    private function own(Request $request, string $kind, string $id): Payment|ExecutorPayment
    {
        $user = $request->user();

        if ($kind === 'e') {
            $p = ExecutorPayment::find($id);
            abort_unless($p && $p->user_id === $user->id, 404);
        } else {
            $p = Payment::find($id);
            abort_unless($p && $user->company && $p->company_id === $user->company->id, 404);
        }

        return $p;
    }

    private function billingRoute(Payment|ExecutorPayment $p): string
    {
        return $p instanceof ExecutorPayment ? \App\Support\LegacyRoute::url('me.billing') : \App\Support\LegacyRoute::url('cabinet.billing');
    }

    /** Страница оплаты: окно Robokassa поверх сайта (iframe) или переход на её страницу. */
    public function checkout(Request $request, string $kind, string $id)
    {
        $p = $this->own($request, $kind, $id);

        if ($p->status !== 'pending') {
            return redirect()->to($this->billingRoute($p))->with('status', 'Этот платёж уже не ожидает оплаты.');
        }

        abort_unless(PaymentDriver::robokassa(), 404);

        try {
            $gp = $this->gateway->start($p);
        } catch (DomainException $e) {
            return redirect()->to($this->billingRoute($p))->with('error', $e->getMessage());
        }

        return view('payments.robokassa-checkout', [
            'payment' => $p,
            'kind' => $kind,
            'gp' => $gp,
            'params' => $this->gateway->checkoutParams($gp, $p),
            'iframe' => Robokassa::iframe(),
            'formUrl' => Robokassa::FORM_URL,
            'scriptUrl' => Robokassa::IFRAME_JS,
            'billingUrl' => $this->billingRoute($p),
        ]);
    }

    /** Опрос со страницы оплаты. Если ответа от Robokassa долго нет, сами спрашиваем статус (не чаще раза в 20 секунд). */
    public function status(Request $request, string $kind, string $id)
    {
        $p = $this->own($request, $kind, $id);
        $gp = GatewayPayment::where('payable_type', GatewayPayment::typeOf($p))->where('payable_id', $p->id)->latest('id')->first();

        if ($gp && $gp->status === 'pending' && $gp->created_at->lt(now()->subSeconds(30))
            && (! $gp->checked_at || $gp->checked_at->lt(now()->subSeconds(20)))) {
            $this->gateway->sync($gp);
        }

        return response()->json(['status' => $p->fresh()->status]);
    }

    public function cancel(Request $request, string $kind, string $id)
    {
        $p = $this->own($request, $kind, $id);

        // Если оплата уже ушла, но уведомление ещё не дошло, отменять нельзя: сначала спрашиваем Robokassa
        foreach (GatewayPayment::where('payable_type', GatewayPayment::typeOf($p))->where('payable_id', $p->id)->where('status', 'pending')->get() as $gp) {
            $this->gateway->sync($gp);
        }

        $p->refresh();

        if ($p->status === 'pending') {
            $p->update(['status' => 'failed']);

            return redirect()->to($this->billingRoute($p))->with('error', 'Платёж отменён.');
        }

        return redirect()->to($this->billingRoute($p))->with('status', 'Платёж уже оплачен.');
    }

    /**
     * ResultURL — уведомление сервера Robokassa. Единственный (вместе с OpStateExt) источник подтверждения оплаты.
     * Ответ OK{InvId}; при ошибке — 400, и Robokassa повторит уведомление.
     */
    public function result(Request $request)
    {
        $in = $request->all();

        try {
            return response($this->gateway->handleResult($in), 200)->header('Content-Type', 'text/plain');
        } catch (DomainException $e) {
            // Не наш платёж (например, тестовый с dev): пересылаем на dev, если он задан, — там подпись проверят тестовым паролем
            if ($relayed = $this->relayResult($request)) {
                return $relayed;
            }
            Log::warning($e->getMessage(), ['ip' => $request->ip()]);

            return response('bad sign', 400)->header('Content-Type', 'text/plain');
        }
    }

    /** Адрес dev для пересылки (только на боевом). Уже пересланный запрос и пересылку самому себе не пересылаем. */
    private function relayBase(): ?string
    {
        $base = rtrim((string) config('services.robokassa.relay_base'), '/');

        if ($base === '' || request()->hasHeader('X-Slonj-Relay') || $base === rtrim((string) config('app.url'), '/')) {
            return null;
        }

        return $base;
    }

    private function relayResult(Request $request): ?\Illuminate\Http\Response
    {
        if (! $base = $this->relayBase()) {
            return null;
        }
        try {
            $res = \Illuminate\Support\Facades\Http::timeout(8)->asForm()->withHeaders(['X-Slonj-Relay' => '1'])
                ->post($base.'/payments/robokassa/result', $request->all());
        } catch (\Throwable $e) {
            Log::warning('Robokassa: пересылка уведомления на dev не удалась: '.$e->getMessage());

            return null;
        }
        if ($res->successful() && str_starts_with(trim($res->body()), 'OK')) {
            Log::info('Robokassa: уведомление переслано на dev и принято', ['InvId' => $request->input('InvId')]);

            return response(trim($res->body()), 200)->header('Content-Type', 'text/plain');
        }

        return null;
    }

    /**
     * ResultUrl2: если пришли обычные параметры (InvId, OutSum, SignatureValue) — обрабатываем как ResultURL.
     * Иначе записываем запрос в ленту админки, чтобы увидеть формат; оплату тогда подтвердит запрос статуса.
     */
    public function result2(Request $request)
    {
        $in = $request->all();

        if (isset($in['InvId'], $in['OutSum'], $in['SignatureValue'])) {
            return $this->result($request);
        }

        $raw = mb_substr((string) $request->getContent(), 0, 3000);
        Log::info('Robokassa Result2: формат не распознан', ['ip' => $request->ip(), 'body' => $raw, 'query' => $request->query()]);
        try {
            app(\App\Services\AdminNotificationService::class)->notify('info', 'Robokassa: уведомление ResultUrl2 в незнакомом формате',
                'IP '.$request->ip().'. Тело (начало): '.mb_substr($raw !== '' ? $raw : json_encode($in, JSON_UNESCAPED_UNICODE), 0, 1500));
        } catch (\Throwable $e) {
            report($e);
        }

        return response('OK', 200)->header('Content-Type', 'text/plain');
    }

    /** SuccessURL: адресу не верим, статус берём из базы, а если оплата ещё не подтверждена — спрашиваем Robokassa. */
    public function success(Request $request)
    {
        return $this->landing($request, true);
    }

    /** FailURL: покупатель отказался или оплата не прошла. Платёж остаётся «ожидает оплаты», можно попробовать снова. */
    public function fail(Request $request)
    {
        return $this->landing($request, false);
    }

    private function landing(Request $request, bool $success)
    {
        $gp = GatewayPayment::find((int) $request->input('InvId'));

        // Возврат покупателя после тестового платежа dev пришёл на боевой: подпись не сходится с нашим платежом —
        // отправляем покупателя на dev (там подпись проверят тестовым паролем). Возврат с отказом (Fail) не пересылаем: в нём нет подписи.
        if ($success && ($base = $this->relayBase()) && $request->filled('SignatureValue')
            && (! $gp || ! Robokassa::validSuccess($request->all(), (bool) $gp->is_test))) {
            return redirect()->away($base.'/payments/robokassa/success?'.http_build_query($request->except(['_token'])));
        }
        $p = $gp?->payable();

        // Подписанный SuccessURL пришёл от Robokassa: сразу уточняем статус, не дожидаясь ResultURL
        $signed = $success && $gp && Robokassa::validSuccess($request->all(), (bool) $gp->is_test);
        if ($gp && $gp->status === 'pending' && ($success ? $signed : true)) {
            $this->gateway->sync($gp);
            $gp->refresh();
            $p?->refresh();
        }

        // Тестовый платёж (IsTest=1): Robokassa не видит его в запросе статуса, а ResultURL магазина ведёт на боевой сайт.
        // Поэтому для теста достаточно подписанного паролем №1 SuccessURL с той же суммой. Реальные платежи так не засчитываются.
        if ($signed && $gp->is_test && $gp->status === 'pending'
            && (int) round(((float) $request->input('OutSum')) * 100) === (int) $gp->amount_kopecks) {
            $this->gateway->complete($gp, 'success-test');
            $p?->refresh();
        }

        // Чужой платёж не показываем: только итог без подробностей
        $user = $request->user();
        $mine = $p && $user && ($p instanceof ExecutorPayment ? $p->user_id === $user->id : ($user->company && $p->company_id === $user->company->id));

        $state = match (true) {
            ! $p => 'unknown',
            in_array($p->status, ['paid', 'partially_refunded', 'refunded'], true) => 'paid',
            default => $success ? 'checking' : 'failed',
        };

        return view('payments.robokassa-return', [
            'state' => $state,
            'payment' => $mine ? $p : null,
            'kind' => $p instanceof ExecutorPayment ? 'e' : 'c',
            'billingUrl' => $p ? $this->billingRoute($p) : route('home'),
        ]);
    }
}
