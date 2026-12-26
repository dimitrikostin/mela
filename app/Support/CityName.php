<?php

namespace App\Support;

/**
 * Названия городов для текстов и адресов: «во Владимире», «в Гусь-Хрустальном», адрес vladimir, gus-khrustalnyy.
 * Склонение по простым правилам; неправильный вариант можно заменить вручную (Админка → Города, поле «В городе»).
 */
class CityName
{
    /** Не склоняются или склоняются не по правилам. */
    private const EXCEPTIONS = [
        'сочи' => 'Сочи', 'тольятти' => 'Тольятти', 'улан-удэ' => 'Улан-Удэ', 'петропавловск-камчатский' => 'Петропавловске-Камчатском',
        'москва' => 'Москве', 'юрьев-польский' => 'Юрьеве-Польском', 'вышний волочёк' => 'Вышнем Волочке', 'орёл' => 'Орле', 'орел' => 'Орле', 'пушкин' => 'Пушкине', 'королёв' => 'Королёве',
    ];

    /** Для карточек: «г. Владимир»; если тип уже указан (пгт, с., д., пос.) — как есть; «Онлайн» — без сокращения. */
    public static function label(?string $place): ?string
    {
        $place = trim((string) $place);
        if ($place === '' || $place === 'Онлайн') {
            return $place ?: null;
        }

        return preg_match('/^(г\.|гор\.|пгт|рп|с\.|д\.|пос\.|п\.|ст-ца|х\.)\s/u', $place) ? $place : 'г. '.$place;
    }

    /** «во Владимире», «в Коврове». */
    public static function in(string $name): string
    {
        $loc = self::locative(trim($name));

        return self::preposition($loc).' '.$loc;
    }

    public static function locative(string $name): string
    {
        $key = mb_strtolower($name);
        if (isset(self::EXCEPTIONS[$key])) {
            return self::EXCEPTIONS[$key];
        }

        // Ростов-на-Дону → Ростове-на-Дону
        if (preg_match('/^(.+?)(-на-.+)$/iu', $name, $m)) {
            return self::word($m[1]).$m[2];
        }

        // Гусь-Хрустальный → Гусь-Хрустальном, Санкт-Петербург → Санкт-Петербурге, Йошкар-Ола → Йошкар-Оле
        if (str_contains($name, '-')) {
            $parts = explode('-', $name);
            $last = array_pop($parts);

            return implode('-', $parts).'-'.self::word($last);
        }

        // Нижний Новгород → Нижнем Новгороде
        return implode(' ', array_map(fn ($w) => self::word($w), explode(' ', $name)));
    }

    private static function word(string $w): string
    {
        $l = mb_strtolower($w);
        $ends = fn (string $e) => mb_substr($l, -mb_strlen($e)) === $e;
        $cut = fn (int $n, string $add) => mb_substr($w, 0, mb_strlen($w) - $n).$add;

        return match (true) {
            mb_strlen($l) < 3 => $w,
            // прилагательные
            $ends('кий'), $ends('гий'), $ends('хий') => $cut(2, 'ом'),
            $ends('ый'), $ends('ой') => $cut(2, 'ом'),
            $ends('ий') => $cut(2, 'ем'),
            $ends('ая') => $cut(2, 'ой'),
            $ends('яя') => $cut(2, 'ей'),
            $ends('ое') => $cut(2, 'ом'),
            $ends('ее') => $cut(2, 'ем'),
            $ends('ые') => $cut(2, 'ых'),
            $ends('ие') => $cut(2, 'их'),
            // множественное число: Вязники → Вязниках, Чебоксары → Чебоксарах, Мытищи → Мытищах
            (bool) preg_match('/[кгхчщжш]и$/u', $l), $ends('ы') => $cut(1, 'ах'),
            $ends('ия') => $cut(1, 'и'),
            $ends('а'), $ends('я') => $cut(1, 'е'),
            $ends('ль') => $cut(1, 'е'),
            $ends('ь') => $cut(1, 'и'),
            $ends('ец') => $cut(2, 'це'),
            $ends('й') => $cut(1, 'е'),
            // на гласную (Кольчугино, Иваново, Улан-Удэ) — как пишут в поиске, без изменения
            (bool) preg_match('/[оеэиуюё]$/u', $l) => $w,
            default => $w.'е',
        };
    }

    private static function preposition(string $loc): string
    {
        $l = mb_strtolower($loc);

        return preg_match('/^[вф][бвгджзйклмнпрстфхцчшщ]/u', $l) ? 'во' : 'в';
    }

    /** Адрес из названия: Владимир → vladimir, Гусь-Хрустальный → gus-khrustalnyy. */
    public static function slug(string $name): string
    {
        $map = ['а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e', 'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y',
            'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f',
            'х' => 'kh', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shch', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya'];
        $s = strtr(mb_strtolower(trim($name)), $map);
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);

        return trim((string) $s, '-') ?: 'city';
    }
}
