<?php

namespace App\Payments;

use App\Support\SiteSettings;
use DomainException;
use Illuminate\Support\Facades\Http;

/**
 * Низкоуровневая работа с Robokassa: подписи, параметры формы оплаты, проверка ResultURL/SuccessURL,
 * статус операции (XML OpStateExt) и API возвратов (JWT, пароль №3).
 * Пароли берутся только из config/services.php (.env), в базе и в админке их нет.
 */
class Robokassa
{
    public const FORM_URL = 'https://auth.robokassa.ru/Merchant/Index.aspx';
    public const IFRAME_JS = 'https://auth.robokassa.ru/Merchant/bundle/robokassa_iframe.js';
    public const OPSTATE_URL = 'https://auth.robokassa.ru/Merchant/WebService/Service.asmx/OpStateExt';
    public const REFUND_URL = 'https://services.robokassa.ru/RefundService/Refund/Create';
    public const REFUND_STATE_URL = 'https://services.robokassa.ru/RefundService/Refund/GetState';

    public const ALGOS = ['md5', 'sha1', 'sha256', 'sha384', 'sha512', 'ripemd160'];

    /* ---------- Настройки из админки ---------- */

    public static function switchedOn(): bool
    {
        return SiteSettings::get('robokassa_on') === '1';
    }

    /** Тестовые платежи (IsTest=1, тестовые пароли). По умолчанию включено, пока явно не выбран боевой режим. */
    public static function testMode(): bool
    {
        return match (self::lockedMode()) {
            'test' => true,
            'live' => false,
            default => SiteSettings::get('robokassa_test', '1') !== '0',
        };
    }

    /** Режим из .env (ROBOKASSA_MODE): test | live — админка его не меняет; null — режим выбирается в админке. */
    public static function lockedMode(): ?string
    {
        $m = strtolower(trim((string) config('services.robokassa.mode')));

        return in_array($m, ['test', 'live'], true) ? $m : null;
    }

    /** Окно оплаты поверх сайта (iframe) или переход на страницу Robokassa. */
    public static function iframe(): bool
    {
        return SiteSettings::get('robokassa_iframe', '1') !== '0';
    }

    /** Передавать чек 54-ФЗ (Receipt). Нужна подключённая фискализация в магазине Robokassa. */
    public static function receiptOn(): bool
    {
        return SiteSettings::get('robokassa_receipt') === '1';
    }

    /** Включена в админке и заполнены пароли для выбранного режима. */
    public static function enabled(): bool
    {
        return self::switchedOn() && self::configured(self::testMode());
    }

    /** @return string[] Чего не хватает в .env для режима (названия переменных, без значений). */
    public static function missing(bool $test): array
    {
        $c = config('services.robokassa');
        $need = ['ROBOKASSA_LOGIN' => $c['login'] ?? null];

        if ($test) {
            $need += ['ROBOKASSA_TEST_PASSWORD1' => $c['test_password1'] ?? null, 'ROBOKASSA_TEST_PASSWORD2' => $c['test_password2'] ?? null];
        } else {
            $need += ['ROBOKASSA_PASSWORD1' => $c['password1'] ?? null, 'ROBOKASSA_PASSWORD2' => $c['password2'] ?? null];
        }

        $out = array_keys(array_filter($need, fn ($v) => blank($v)));

        if (! in_array(self::algo(), self::ALGOS, true)) {
            $out[] = 'ROBOKASSA_HASH';
        }

        return $out;
    }

    public static function configured(bool $test): bool
    {
        return self::missing($test) === [];
    }

    public static function refundsConfigured(): bool
    {
        return filled(config('services.robokassa.password3'));
    }

    /* ---------- Подписи ---------- */

    public static function login(): string
    {
        return (string) config('services.robokassa.login');
    }

    public static function algo(): string
    {
        return strtolower((string) config('services.robokassa.hash', 'md5'));
    }

    private static function pass(int $n, bool $test): string
    {
        $key = ($test && $n < 3 ? 'test_' : '').'password'.$n;

        return (string) config('services.robokassa.'.$key);
    }

    public static function hash(string $s): string
    {
        return hash(self::algo(), $s);
    }

    /** Shp_* параметры в подписи: по алфавиту, вида Shp_x=value. */
    private static function shpTail(array $shp): string
    {
        ksort($shp, SORT_STRING);
        $parts = [];

        foreach ($shp as $k => $v) {
            $parts[] = $k.'='.$v;
        }

        return $parts ? ':'.implode(':', $parts) : '';
    }

    public static function outSum(int $kopecks): string
    {
        return number_format($kopecks / 100, 2, '.', '');
    }

    /**
     * Параметры для формы оплаты / Robokassa.StartPayment.
     * Подпись: MerchantLogin:OutSum:InvId[:Receipt]:Пароль№1[:Shp_…].
     *
     * @param  array<string,string>  $shp
     */
    public static function checkoutParams(int $invId, int $kopecks, string $description, bool $test, ?array $receipt, ?string $email, array $shp = []): array
    {
        $sum = self::outSum($kopecks);
        $receiptStr = $receipt ? urlencode(json_encode($receipt, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) : null;
        // Подпись: MerchantLogin:OutSum:InvId:[Receipt]:[ResultUrl2:SuccessUrl2:SuccessUrl2Method:FailUrl2:FailUrl2Method]:Пароль#1:[Shp_*]
        // (модификаторы — строго в порядке из документации Robokassa, «Сборка подписи SignatureValue»)
        $own = (bool) config('services.robokassa.own_callbacks');
        $mods = [];
        if ($receiptStr !== null) {
            $mods[] = $receiptStr;
        }
        if ($own) {
            array_push($mods, route('robokassa.result2'), route('robokassa.success'), 'POST', route('robokassa.fail'), 'POST');
        }
        $base = implode(':', array_merge([self::login(), $sum, $invId], $mods, [self::pass(1, $test)])).self::shpTail($shp);

        $p = [
            'MerchantLogin' => self::login(),
            'OutSum' => $sum,
            'InvId' => $invId,
            'Description' => mb_substr($description, 0, 100),
            'Culture' => 'ru',
            'Encoding' => 'utf-8',
        ];

        if ($receiptStr !== null) {
            $p['Receipt'] = $receiptStr;
        }
        if ($email) {
            $p['Email'] = $email;
        }
        if ($test) {
            $p['IsTest'] = 1;
        }
        // В магазине Robokassa прописаны адреса боевого сайта; dev передаёт свои (они входят в подпись).
        // ResultUrl2 — дополнительное уведомление об оплате на этот сайт (обработчик result2 понимает обычный формат и записывает любой другой).
        if ($own) {
            $p['ResultUrl2'] = route('robokassa.result2');
            $p['SuccessUrl2'] = route('robokassa.success');
            $p['SuccessUrl2Method'] = 'POST';
            $p['FailUrl2'] = route('robokassa.fail');
            $p['FailUrl2Method'] = 'POST';
        }

        $p += $shp;
        $p['SignatureValue'] = self::hash($base);

        return $p;
    }

    /** @return array<string,string> */
    public static function shpFrom(array $input): array
    {
        $shp = [];

        foreach ($input as $k => $v) {
            if (is_string($k) && stripos($k, 'shp_') === 0 && is_scalar($v)) {
                $shp[$k] = (string) $v;
            }
        }

        return $shp;
    }

    /** ResultURL: OutSum:InvId:Пароль№2[:Shp_…]. */
    public static function validResult(array $in, bool $test): bool
    {
        return self::checkSig($in, self::pass(2, $test));
    }

    /** SuccessURL: OutSum:InvId:Пароль№1[:Shp_…]. Подтверждает только то, что адрес пришёл от Robokassa, но не оплату. */
    public static function validSuccess(array $in, bool $test): bool
    {
        return self::checkSig($in, self::pass(1, $test));
    }

    private static function checkSig(array $in, string $password): bool
    {
        $sig = (string) ($in['SignatureValue'] ?? '');

        if ($sig === '' || $password === '' || ! isset($in['OutSum'], $in['InvId'])) {
            return false;
        }

        $expected = self::hash($in['OutSum'].':'.$in['InvId'].':'.$password.self::shpTail(self::shpFrom($in)));

        return hash_equals(strtolower($expected), strtolower($sig));
    }

    /* ---------- Статус операции ---------- */

    /**
     * XML-интерфейс OpStateExt. Подпись: MerchantLogin:InvoiceID:Пароль№2.
     *
     * @return array{result:int,state:?int,op_key:?string,sum:?string,raw:string}
     */
    public static function opState(int $invId, bool $test): array
    {
        $q = [
            'MerchantLogin' => self::login(),
            'InvoiceID' => $invId,
            'Signature' => self::hash(self::login().':'.$invId.':'.self::pass(2, $test)),
        ];

        if ($test) {
            $q['IsTest'] = 1;
        }

        $res = Http::timeout((int) config('services.robokassa.timeout', 15))->get(self::OPSTATE_URL, $q);

        if (! $res->successful()) {
            throw new DomainException('Robokassa: статус не получен (HTTP '.$res->status().').');
        }

        return self::parseOpState((string) $res->body());
    }

    /** @return array{result:int,state:?int,op_key:?string,sum:?string,raw:string} */
    public static function parseOpState(string $body): array
    {
        // Пространство имён в ответе мешает обращаться к узлам, убираем его
        $xml = @simplexml_load_string(preg_replace('/\sxmlns(:\w+)?="[^"]*"/', '', $body) ?? '');

        if ($xml === false) {
            throw new DomainException('Robokassa: непонятный ответ на запрос статуса.');
        }

        $state = isset($xml->State->Code) ? trim((string) $xml->State->Code) : '';
        $opKey = isset($xml->Info->OpKey) ? trim((string) $xml->Info->OpKey) : '';

        return [
            'result' => isset($xml->Result->Code) ? (int) $xml->Result->Code : 1000,
            'state' => $state !== '' ? (int) $state : null,
            'op_key' => $opKey !== '' ? $opKey : null,
            'sum' => isset($xml->Info->OutSum) ? trim((string) $xml->Info->OutSum) : null,
            'raw' => mb_substr($body, 0, 2000),
        ];
    }

    /* ---------- Возвраты ---------- */

    private static function b64url(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    /** JWT HS256, подписанный паролем №3. Payload компактный, как требует документация (без пробелов и переносов). */
    public static function jwt(array $payload): string
    {
        $head = self::b64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body = self::b64url(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $sig = self::b64url(hash_hmac('sha256', $head.'.'.$body, self::pass(3, false), true));

        return $head.'.'.$body.'.'.$sig;
    }

    /**
     * Создать возврат. $kopecks = null — полный возврат. $items — позиции чека возврата (без них чек возврата не формируется).
     *
     * @return string requestId
     */
    public static function refund(string $opKey, ?int $kopecks, ?array $items): string
    {
        if (! self::refundsConfigured()) {
            throw new DomainException('Возврат через Robokassa невозможен: не задан ROBOKASSA_PASSWORD3 (пароль №3 для API возвратов).');
        }

        $payload = ['OpKey' => $opKey];

        if ($kopecks !== null) {
            $payload['RefundSum'] = round($kopecks / 100, 2);
        }
        if ($items) {
            $payload['InvoiceItems'] = $items;
        }

        $jwt = self::jwt($payload);

        // По документации JWT-строка передаётся телом POST как есть. Если сервер не понял тело (ответ без поля success),
        // пробуем второй вариант — строку в кавычках (application/json). Непринятый запрос возврат не создаёт, повтор безопасен.
        $order = config('services.robokassa.refund_body') === 'json' ? ['json', 'raw'] : ['raw', 'json'];

        foreach ($order as $mode) {
            try {
                $http = Http::timeout((int) config('services.robokassa.timeout', 15))->acceptJson();
                $res = $mode === 'raw'
                    ? $http->withBody($jwt, 'text/plain')->post(self::REFUND_URL)
                    : $http->withBody(json_encode($jwt), 'application/json')->post(self::REFUND_URL);
            } catch (\Throwable $e) {
                throw new DomainException('Robokassa недоступна, возврат не оформлен. Попробуйте позже.');
            }

            if (is_array($res->json()) && array_key_exists('success', $res->json())) {
                break;
            }
        }

        $j = $res->json();

        if (! is_array($j) || empty($j['success']) || empty($j['requestId'])) {
            $msg = is_array($j) ? ($j['message'] ?? null) : null;
            $msg = [
                'NotEnoughOperationFunds' => 'по операции недостаточно средств для такого возврата (NotEnoughOperationFunds)',
            ][$msg] ?? $msg;

            throw new DomainException('Robokassa отклонила возврат: '.($msg ?: 'HTTP '.$res->status()).'.');
        }

        return (string) $j['requestId'];
    }

    /** @return array{label:?string,amount:?float,message:?string} */
    public static function refundState(string $requestId): array
    {
        $res = Http::timeout((int) config('services.robokassa.timeout', 15))->get(self::REFUND_STATE_URL, ['id' => $requestId]);
        $j = (array) $res->json();

        return ['label' => $j['label'] ?? null, 'amount' => isset($j['amount']) ? (float) $j['amount'] : null, 'message' => $j['message'] ?? null];
    }
}
