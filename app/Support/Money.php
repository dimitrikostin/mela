<?php

namespace App\Support;

class Money
{
    public static function format(int $kopecks): string
    {
        return number_format($kopecks / 100, $kopecks % 100 ? 2 : 0, ',', ' ').' ₽';
    }

    /** «1500», «1 500,50» → копейки; пустая строка → null; неверный формат → false. */
    public static function parseRubles(?string $input): int|false|null
    {
        $v = str_replace([' ', "\u{00A0}"], '', trim((string) $input));

        if ($v === '') {
            return null;
        }

        return preg_match('/^\d{1,9}([.,]\d{1,2})?$/', $v) ? (int) round(((float) str_replace(',', '.', $v)) * 100) : false;
    }
}
