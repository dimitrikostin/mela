<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Ref-номер объявления: 8 знаков из заглавных латинских букв и цифр (без похожих 0/O, 1/I/L), например K7M3Q9TP.
 * Справочный: виден только владельцу в личном кабинете, удобен для обращений в поддержку. Уникален сразу
 * для вакансий и услуг, поэтому по номеру однозначно находится объявление.
 */
class RefCode
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    public const TABLES = ['vacancies', 'executor_services', 'service_requests'];

    public static function make(): string
    {
        for ($i = 0; $i < 20; $i++) {
            $code = self::random();
            if (! self::taken($code)) {
                return $code;
            }
        }

        throw new \RuntimeException('Не удалось подобрать свободный ref-номер');
    }

    private static function random(): string
    {
        do {
            $s = '';
            for ($i = 0; $i < 8; $i++) {
                $s .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (! preg_match('/\d/', $s) || ! preg_match('/[A-Z]/', $s)); // и буквы, и цифры

        return $s;
    }

    private static function taken(string $code): bool
    {
        foreach (self::TABLES as $t) {
            if (! \Illuminate\Support\Facades\Schema::hasColumn($t, 'ref')) {
                continue; // миграция заявок ещё не прошла
            }
            if (DB::table($t)->where('ref', $code)->exists()) {
                return true;
            }
        }

        return false;
    }
}
