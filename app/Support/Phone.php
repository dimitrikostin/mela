<?php

namespace App\Support;

class Phone
{
    /** Приводит российский номер к виду +7XXXXXXXXXX; null — если это не похоже на российский номер. */
    public static function normalize(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);

        if (strlen($digits) === 11 && in_array($digits[0], ['7', '8'], true)) {
            $digits = substr($digits, 1);
        }

        // 10 цифр: код 3xx, 4xx, 8xx (города) или 9xx (мобильные)
        if (! preg_match('/^[3489]\d{9}$/', $digits)) {
            return null;
        }

        return '+7'.$digits;
    }

    /** +79123456789 → +7 (912) 345-67-89 */
    public static function format(?string $normalized): string
    {
        if (! $normalized || ! preg_match('/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/', $normalized, $m)) {
            return (string) $normalized;
        }

        return "+7 ({$m[1]}) {$m[2]}-{$m[3]}-{$m[4]}";
    }
}
