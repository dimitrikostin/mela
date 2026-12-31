<?php

namespace App\Payments;

use App\Models\ExecutorPayment;
use App\Models\GatewayPayment;
use App\Models\GatewayRefund;
use App\Models\Payment;
use App\Services\AdminNotificationService;
use App\Services\BillingService;
use App\Services\ExecutorBillingService;
use App\Services\InvoiceService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Оплата через Robokassa поверх платежей сайта (Payment / ExecutorPayment).
 * Оплату подтверждает только сервер: ResultURL с подписью паролем №2 или запрос статуса OpStateExt.
 * SuccessURL и FailURL ничего не меняют, они лишь показывают статус из базы (и запускают проверку статуса).
 */
class GatewayService
{
    /** Через сколько минут незавершённая попытка заменяется новой (новый InvId). */
    private const REUSE_MINUTES = 60;

    public function __construct(private AdminNotificationService $admin) {}

    /** Попытка оплаты для платежа сайта: та же, если недавняя и с той же суммой и режимом, иначе новая. */
    public function start(Payment|ExecutorPayment $p): GatewayPayment
    {
        if ($p->status !== 'pending') {
            throw new DomainException('Этот платёж уже не ожидает оплаты.');
        }

        $test = Robokassa::testMode();
        $type = GatewayPayment::typeOf($p);

        $gp = GatewayPayment::where('payable_type', $type)->where('payable_id', $p->id)
            ->where('status', 'pending')->where('is_test', $test)->where('amount_kopecks', $p->amount_kopecks)
            ->where('created_at', '>', now()->subMinutes(self::REUSE_MINUTES))
            ->latest('id')->first();

        return $gp ?? GatewayPayment::create([
            'payable_type' => $type,
            'payable_id' => $p->id,
            'is_test' => $test,
            'amount_kopecks' => $p->amount_kopecks,
            'receipt' => Robokassa::receiptOn() ? $this->receipt($p) : null,
            'meta' => ['invoice' => InvoiceService::number($p)],
        ]);
    }

    /** Параметры для Robokassa.StartPayment и для формы. */
    public function checkoutParams(GatewayPayment $gp, Payment|ExecutorPayment $p): array
    {
        $number = ($gp->meta ?? [])['invoice'] ?? InvoiceService::number($p);

        return Robokassa::checkoutParams(
            (int) $gp->id,
            (int) $gp->amount_kopecks,
            'Оплата по счёту '.$number.' на '.parse_url((string) config('app.url'), PHP_URL_HOST),
            (bool) $gp->is_test,
            $gp->receipt,
            $this->email($p),
            ['Shp_inv' => $number],
        );
    }

    private function email(Payment|ExecutorPayment $p): ?string
    {
        return $p instanceof ExecutorPayment
            ? $p->user?->email
            : $p->company?->user?->email;
    }

    /**
     * Состав чека (Receipt). По нему Робочеки СМЗ формируют чек в «Мой налог»: наименование позиции становится
     * наименованием услуги в чеке ФНС, сумма — суммой дохода. Поэтому наименование — понятное описание услуги сайта,
     * без текста, введённого пользователем (названия услуги или компании), кавычек и спецсимволов. Одна позиция = вся сумма платежа.
     */
    public function receipt(Payment|ExecutorPayment $p): array
    {
        $r = ['items' => [$this->item(self::receiptName($p), (int) $p->amount_kopecks)]];

        if ($sno = config('services.robokassa.sno')) {
            $r = ['sno' => $sno] + $r;
        }

        return $r;
    }

    /** Наименование услуги для чека: что оплачено и на каком сайте. */
    public static function receiptName(Payment|ExecutorPayment $p): string
    {
        $site = preg_replace('/^dev\./', '', (string) parse_url((string) config('app.url'), PHP_URL_HOST)) ?: 'мена.рф';

        if ($p instanceof ExecutorPayment) {
            $months = max(1, (int) $p->months);
            $term = $months === 1 ? '30 дней' : $months.' мес.';

            return "Размещение услуги исполнителя в каталоге сайта {$site}, срок {$term}";
        }

        $plan = $p->plan_id ? \App\Models\Plan::find($p->plan_id) : null;
        $meta = (array) $p->meta;
        $days = (int) config('slonj.vacancy_days', 21);

        return match ($p->purpose) {
            'boost' => 'Приоритетное размещение вакансий на сайте '.$site.', '.max(1, (int) ($meta['days'] ?? 1)).' сут.',
            'subscription' => 'Подписка на размещение вакансий на сайте '.$site,
            default => ($n = (int) ($plan?->vacancies_limit ?? 1)) > 1
                ? 'Пакет из '.$n.' публикаций вакансий на сайте '.$site.', срок публикации каждой '.$days.' '.trans_choice('день|дня|дней', $days, [], 'ru')
                : 'Публикация 1 вакансии на сайте '.$site.', срок публикации '.$days.' '.trans_choice('день|дня|дней', $days, [], 'ru'),
        };
    }

    private function item(string $name, int $kopecks): array
    {
        return [
            'name' => mb_substr(trim(preg_replace('/[^\p{L}\p{N}\s.,:;()\-]+/u', '', $name)), 0, 128),
            'quantity' => 1,
            'sum' => round($kopecks / 100, 2),
            'payment_method' => 'full_payment',
            'payment_object' => 'service',
            'tax' => (string) config('services.robokassa.tax', 'none'),
        ];
    }

    /* ---------- Уведомления Robokassa ---------- */

    /**
     * ResultURL. Возвращает строку OK{InvId} или бросает исключение (Robokassa повторит уведомление).
     */
    public function handleResult(array $in): string
    {
        $invId = (int) ($in['InvId'] ?? 0);
        $gp = $invId ? GatewayPayment::find($invId) : null;

        if (! $gp) {
            throw new DomainException('Robokassa ResultURL: неизвестный InvId '.$invId);
        }

        if (! Robokassa::validResult($in, (bool) $gp->is_test)) {
            throw new DomainException('Robokassa ResultURL: неверная подпись для InvId '.$invId);
        }

        // Сумма должна совпасть с нашей: подменить её в ссылке нельзя (подпись), но проверяем и это
        if ((int) round(((float) $in['OutSum']) * 100) !== (int) $gp->amount_kopecks) {
            throw new DomainException('Robokassa ResultURL: сумма '.$in['OutSum'].' не совпадает с суммой платежа для InvId '.$invId);
        }

        $this->complete($gp, 'result');

        return 'OK'.$gp->id;
    }

    /** Деньги получены: исполняем платёж сайта (один раз). */
    public function complete(GatewayPayment $gp, string $via, ?string $opKey = null): void
    {
        DB::transaction(function () use ($gp, $via, $opKey) {
            $gp = GatewayPayment::whereKey($gp->id)->lockForUpdate()->firstOrFail();

            if (in_array($gp->status, ['paid', 'duplicate'], true)) {
                if ($opKey && ! $gp->op_key) {
                    $gp->update(['op_key' => $opKey]);
                }

                return;
            }

            $p = $gp->payable();
            $meta = (array) $gp->meta;
            $meta['confirmed_via'] = $via;

            if (! $p) {
                $gp->update(['status' => 'paid', 'paid_at' => now(), 'op_key' => $opKey ?? $gp->op_key, 'meta' => $meta, 'last_error' => 'Платёж сайта не найден']);
                $this->admin->notify('warning', 'Robokassa: оплата без платежа сайта', 'InvId '.$gp->id.': деньги получены, но платёж сайта не найден. Проверьте и при необходимости верните деньги в кабинете Robokassa.');

                return;
            }

            // Платёж уже оплачен другой попыткой (две вкладки): вторая оплата — повтор, деньги нужно вернуть
            if (in_array($p->status, ['paid', 'partially_refunded', 'refunded'], true)) {
                $gp->update(['status' => 'duplicate', 'paid_at' => now(), 'op_key' => $opKey ?? $gp->op_key, 'meta' => $meta]);
                $this->admin->notify('warning', 'Robokassa: повторная оплата', 'Счёт '.($meta['invoice'] ?? $p->id).' оплачен второй раз (InvId '.$gp->id.', '.\App\Support\Money::format($gp->amount_kopecks).'). Верните повторную оплату в кабинете Robokassa.');

                return;
            }

            // Платёж уже закрыт как брошенный, а деньги пришли: возвращаем его в ожидание и исполняем
            if ($p->status === 'failed') {
                $p->update(['status' => 'pending']);
            }

            $p->forceFill(['provider' => 'robokassa'])->save();

            try {
                $p instanceof ExecutorPayment
                    ? app(ExecutorBillingService::class)->fulfill($p)
                    : app(BillingService::class)->fulfill($p);
                $error = null;
            } catch (DomainException $e) {
                // Деньги получены, но выдать услугу нельзя (например, услугу заблокировали): разбирается администратор
                $error = $e->getMessage();
                $this->admin->notify('warning', 'Robokassa: оплата не исполнена', 'Счёт '.($meta['invoice'] ?? $p->id).': '.$error.' Деньги получены (InvId '.$gp->id.'), оформите возврат.');
            }

            $gp->update(['status' => 'paid', 'paid_at' => now(), 'op_key' => $opKey ?? $gp->op_key, 'meta' => $meta, 'last_error' => $error]);

            // Счёт-квитанция сайта покупателю на почту — после фиксации транзакции
            if ($error === null && ($email = $this->email($p))) {
                DB::afterCommit(function () use ($p, $email) {
                    try {
                        \Illuminate\Support\Facades\Mail::to($email)->queue(new \App\Mail\PaymentReceiptMail($p->fresh()));
                    } catch (\Throwable $e) {
                        report($e);
                    }
                });
            }
        });
    }

    /**
     * Проверка статуса у Robokassa (зависшие операции, SuccessURL, кнопка «Проверить»).
     *
     * @return string статус попытки после проверки
     */
    public function sync(GatewayPayment $gp): string
    {
        if (! Robokassa::configured((bool) $gp->is_test)) {
            return $gp->status;
        }

        try {
            $s = Robokassa::opState((int) $gp->id, (bool) $gp->is_test);
        } catch (\Throwable $e) {
            $gp->update(['checked_at' => now(), 'last_error' => mb_substr($e->getMessage(), 0, 500)]);
            Log::warning('Robokassa OpStateExt', ['inv' => $gp->id, 'error' => $e->getMessage()]);

            return $gp->status;
        }

        $gp->update(['checked_at' => now(), 'state_code' => $s['state'], 'op_key' => $s['op_key'] ?? $gp->op_key]);

        // Код результата 3 — операция не найдена: покупатель ещё не дошёл до оплаты
        if ($s['result'] === 3) {
            if ($gp->status === 'pending' && $gp->created_at->lt(now()->subHours(24))) {
                $gp->update(['status' => 'expired']);
            }

            return $gp->fresh()->status;
        }

        if ($s['result'] !== 0) {
            $gp->update(['last_error' => 'OpStateExt: код '.$s['result']]);

            return $gp->status;
        }

        if ($s['state'] === 100) {
            // Сверяем сумму, если Robokassa её вернула
            if ($s['sum'] !== null && $s['sum'] !== '' && (int) round(((float) $s['sum']) * 100) !== (int) $gp->amount_kopecks) {
                $gp->update(['last_error' => 'OpStateExt: сумма '.$s['sum'].' не совпадает']);
                $this->admin->notify('warning', 'Robokassa: сумма не совпала', 'InvId '.$gp->id.': Robokassa сообщает сумму '.$s['sum'].', а ожидалось '.Robokassa::outSum($gp->amount_kopecks).'. Платёж не исполнен.');

                return $gp->status;
            }

            $this->complete($gp, 'opstate', $s['op_key']);
        } elseif (in_array($s['state'], [10, 60], true) && $gp->status === 'pending') {
            $gp->update(['status' => 'failed']);
        } elseif ($gp->status === 'pending' && $gp->created_at->lt(now()->subDays(3))) {
            // Операция так и не завершилась (5 — создана, 80 — приостановлена): закрываем, позднее уведомление всё равно будет принято
            $gp->update(['status' => 'expired']);
        }

        return $gp->fresh()->status;
    }

    /* ---------- Возвраты ---------- */

    /**
     * Возврат денег через Robokassa для платежа сайта. Вызывается внутри транзакции возврата:
     * если Robokassa отказала, бросается исключение и возврат на сайте не сохраняется.
     * Платёж без оплаты через Robokassa (тестовая кнопка, ручная оплата) — null, деньги возвращаются вручную.
     */
    public function refund(Payment|ExecutorPayment $p, int $kopecks, string $refundType, ?string $refundId): ?GatewayRefund
    {
        $gp = GatewayPayment::paidFor($p);

        if (! $gp) {
            return null;
        }

        $done = (int) $gp->refunds()->whereIn('status', ['processing', 'finished', 'test'])->sum('amount_kopecks');

        if ($done + $kopecks > (int) $gp->amount_kopecks) {
            throw new DomainException('Сумма возвратов превысит сумму оплаты через Robokassa.');
        }

        $row = ['refund_type' => $refundType, 'refund_id' => $refundId, 'amount_kopecks' => $kopecks];

        // Тестовую оплату Robokassa не возвращает: отмечаем возврат как тестовый
        if ($gp->is_test) {
            return $gp->refunds()->create($row + ['status' => 'test', 'message' => 'Тестовая оплата: деньги не списывались']);
        }

        if (! $gp->op_key) {
            $this->sync($gp);
            $gp->refresh();
        }

        if (! $gp->op_key) {
            throw new DomainException('Robokassa не вернула ключ операции (OpKey), возврат через API невозможен. Попробуйте позже или верните деньги в кабинете Robokassa.');
        }

        $full = $done === 0 && $kopecks === (int) $gp->amount_kopecks;
        $items = $gp->receipt ? [[
            'Name' => mb_substr((string) (($gp->receipt['items'][0]['name'] ?? null) ?: 'Возврат за услуги размещения'), 0, 128),
            'Quantity' => 1,
            'Cost' => round($kopecks / 100, 2),
            'Tax' => (string) ($gp->receipt['items'][0]['tax'] ?? config('services.robokassa.tax', 'none')),
            'PaymentMethod' => 'full_payment',
            'PaymentObject' => 'service',
        ]] : null;

        $requestId = Robokassa::refund($gp->op_key, $full ? null : $kopecks, $items);

        return $gp->refunds()->create($row + ['request_id' => $requestId, 'status' => 'processing']);
    }

    /** Статус возврата в Robokassa: finished / processing / canceled. */
    public function syncRefund(GatewayRefund $r): string
    {
        if (! $r->request_id || $r->status !== 'processing') {
            return $r->status;
        }

        try {
            $s = Robokassa::refundState($r->request_id);
        } catch (\Throwable $e) {
            $r->update(['checked_at' => now(), 'message' => mb_substr($e->getMessage(), 0, 500)]);

            return $r->status;
        }

        $status = match ($s['label']) {
            'finished' => 'finished',
            'canceled' => 'canceled',
            default => 'processing',
        };

        $r->update(['status' => $status, 'checked_at' => now(), 'message' => $s['message']]);

        if ($status === 'canceled') {
            $this->admin->notify('warning', 'Robokassa: возврат отменён', 'Возврат '.\App\Support\Money::format($r->amount_kopecks).' по InvId '.$r->gateway_payment_id.' отменён в кабинете Robokassa. На сайте он отмечен как выполненный — проверьте.');
        }

        return $status;
    }
}
