<?php

namespace App\Support;

class WebUrl
{
    /** Адрес сайта без http/https дополняется до https://, пустая строка остаётся пустой. */
    public static function normalize(?string $value): string
    {
        $v = trim((string) $value);

        if ($v === '' || preg_match('~^[a-z][a-z0-9+.\-]*://~i', $v)) {
            return $v;
        }

        return 'https://'.ltrim($v, '/');
    }
}
