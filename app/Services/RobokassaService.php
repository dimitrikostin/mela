<?php

namespace App\Services;

use App\Models\Payment;

/**
 * Интеграция с Robokassa.
 *
 * Подпись запроса на оплату:  MerchantLogin:OutSum:InvId[:Receipt]:Password1[:Shp_a=1:Shp_b=2]
 * Подпись ResultURL:          OutSum:InvId:Password2[:Shp_...]
 * Подпись SuccessURL:         OutSum:InvId:Password1[:Shp_...]
 * Shp_-параметры сортируются по алфавиту.
 *
 * В ЛК Robokassa укажите:
 *   Result URL  — https://ваш-сайт/payments/robokassa/result   (POST)
 *   Success URL — https://ваш-сайт/payments/robokassa/success  (GET)
 *   Fail URL    — https://ваш-сайт/payments/robokassa/fail     (GET)
 */
class RobokassaService
{
    public function isTest(): bool
    {
        return (bool) config('services.robokassa.test');
    }

    public function password1(): string
    {
        return (string) config($this->isTest() ? 'services.robokassa.test_password1' : 'services.robokassa.password1');
    }

    public function password2(): string
    {
        return (string) config($this->isTest() ? 'services.robokassa.test_password2' : 'services.robokassa.password2');
    }

    /** Поля формы, которая POST-ом отправляется на страницу оплаты Robokassa */
    public function paymentFields(Payment $payment): array
    {
        $login = (string) config('services.robokassa.login');
        $outSum = $this->formatSum($payment->amount);
        $invId = (string) $payment->id;
        $shp = ['Shp_package' => $payment->package];

        $parts = [$login, $outSum, $invId];

        $receipt = null;
        if (config('services.robokassa.fiscal')) {
            // URL-кодированный JSON; браузер при отправке формы закодирует его ещё раз — так требует Robokassa
            $receipt = urlencode(json_encode($this->receipt($payment), JSON_UNESCAPED_UNICODE));
            $parts[] = $receipt;
        }

        $parts[] = $this->password1();

        $fields = [
            'MerchantLogin' => $login,
            'OutSum' => $outSum,
            'InvId' => $invId,
            'Description' => mb_substr($payment->description(), 0, 100),
            'Culture' => config('services.robokassa.culture', 'ru'),
            'Encoding' => 'utf-8',
            'Email' => $payment->user?->email,
            'SignatureValue' => $this->sign($parts, $shp),
        ];

        if ($receipt !== null) {
            $fields['Receipt'] = $receipt;
        }
        if ($this->isTest()) {
            $fields['IsTest'] = '1';
        }

        return array_filter($fields, fn ($v) => $v !== null) + $shp;
    }

    public function checkResultSignature(array $request): bool
    {
        return $this->check($request, $this->password2());
    }

    public function checkSuccessSignature(array $request): bool
    {
        return $this->check($request, $this->password1());
    }

    public function formatSum($amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    private function check(array $r, string $password): bool
    {
        $outSum = (string) ($r['OutSum'] ?? $r['out_summ'] ?? '');
        $invId = (string) ($r['InvId'] ?? $r['inv_id'] ?? '');
        $given = (string) ($r['SignatureValue'] ?? $r['crc'] ?? '');

        if ($outSum === '' || $invId === '' || $given === '' || $password === '') {
            return false;
        }

        $shp = array_filter($r, fn ($k) => str_starts_with((string) $k, 'Shp_') || str_starts_with((string) $k, 'shp_'), ARRAY_FILTER_USE_KEY);

        // OutSum берём ровно в том виде, в каком его прислала Robokassa (например, 299.000000)
        $expected = $this->sign([$outSum, $invId, $password], $shp);

        return hash_equals(strtoupper($expected), strtoupper($given));
    }

    private function sign(array $parts, array $shp = []): string
    {
        ksort($shp, SORT_STRING);
        foreach ($shp as $k => $v) {
            $parts[] = $k.'='.$v;
        }

        $algo = strtolower((string) config('services.robokassa.hash', 'md5'));
        if (! in_array($algo, ['md5', 'sha1', 'sha256', 'sha384', 'sha512'], true)) {
            $algo = 'md5';
        }

        return hash($algo, implode(':', $parts));
    }

    private function receipt(Payment $payment): array
    {
        return [
            'sno' => config('services.robokassa.sno'),
            'items' => [[
                'name' => mb_substr($payment->description(), 0, 128),
                'quantity' => 1,
                'sum' => (float) $this->formatSum($payment->amount),
                'payment_method' => 'full_payment',
                'payment_object' => 'service',
                'tax' => config('services.robokassa.tax', 'none'),
            ]],
        ];
    }
}
