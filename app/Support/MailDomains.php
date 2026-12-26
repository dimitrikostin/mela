<?php

namespace App\Support;

/**
 * Списки почтовых доменов, которые администратор правит в админке («Почтовые домены»).
 * Пока список не менялся, берётся значение по умолчанию из config('мела.рф_email').
 *
 *  tlds    — зоны российской почты (ru, su, рф);
 *  domains — отдельные российские почтовые сервисы вне этих зон (yandex.com);
 *  blocked — «двойники» вроде gmail.ru: регистрация с такой почтой запрещена;
 *  public  — почтовые сервисы общего пользования: адрес на них не считается рабочим адресом компании,
 *            даже если тот же домен указан как её сайт.
 *
 * Внутри все записи хранятся в ASCII (рф → xn--p1ai), как и домен адреса при проверке.
 */
class MailDomains
{
    public const LISTS = ['tlds', 'domains', 'blocked', 'public'];

    private static array $memo = [];

    /** @return string[] */
    public static function get(string $list): array
    {
        if (isset(self::$memo[$list])) {
            return self::$memo[$list];
        }

        $raw = SiteSettings::get('mail_'.$list);
        $items = $raw !== null ? self::parse($raw) : self::defaults($list);

        return self::$memo[$list] = $items;
    }

    /** Значение по умолчанию из config. @return string[] */
    public static function defaults(string $list): array
    {
        return self::parse(implode("\n", (array) config('мела.рф_email.'.$list, [])));
    }

    public static function isCustom(string $list): bool
    {
        return SiteSettings::get('mail_'.$list) !== null;
    }

    public static function forget(): void
    {
        self::$memo = [];
    }

    /** Домен совпадает с записью списка или является её поддоменом (mail.gmail.com → gmail.com). */
    public static function matches(string $domain, string $list): bool
    {
        $domain = self::ascii($domain);

        foreach (self::get($list) as $item) {
            if ($domain === $item || str_ends_with($domain, '.'.$item)) {
                return true;
            }
        }

        return false;
    }

    /** Текст списка → записи: по одной в строке (допустимы запятые и пробелы), без @, схемы и точек по краям. @return string[] */
    public static function parse(string $text): array
    {
        $out = [];

        foreach (preg_split('/[\s,;]+/u', $text) ?: [] as $line) {
            $v = self::clean($line);
            if ($v !== '') {
                $out[$v] = true;
            }
        }

        return array_keys($out);
    }

    /** Записи, не похожие на домен или зону. @return string[] */
    public static function invalid(string $text, bool $zones = false): array
    {
        $bad = [];

        foreach (preg_split('/[\s,;]+/u', $text) ?: [] as $line) {
            $v = self::clean($line);
            if ($v === '') {
                continue;
            }
            $ok = $zones
                ? preg_match('/^[a-z0-9-]{2,63}$/', $v)
                : preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63}$/', $v);
            if (! $ok) {
                $bad[] = trim($line);
            }
        }

        return $bad;
    }

    /** Список для поля ввода: по одному в строке, кириллические зоны и домены читаемо (xn--p1ai → рф). */
    public static function toText(array $items): string
    {
        return implode("\n", array_map(fn ($d) => function_exists('idn_to_utf8') ? (idn_to_utf8($d, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $d) : $d, $items));
    }

    public static function save(string $list, array $items): void
    {
        SiteSettings::set('mail_'.$list, implode("\n", $items));
        self::forget();
    }

    /** Вернуть значения из config. */
    public static function reset(): void
    {
        foreach (self::LISTS as $list) {
            SiteSettings::set('mail_'.$list, null);
        }
        self::forget();
    }

    private static function clean(string $v): string
    {
        $v = mb_strtolower(trim($v));
        $v = preg_replace('~^[a-z]+://~', '', $v);
        $v = preg_replace('~[/?#].*$~', '', $v);
        $v = ltrim($v, '@.');
        $v = rtrim($v, '.');

        return self::ascii($v);
    }

    private static function ascii(string $v): string
    {
        $v = mb_strtolower(trim($v));

        if ($v !== '' && function_exists('idn_to_ascii') && preg_match('/[^\x00-\x7F]/', $v)) {
            $v = idn_to_ascii($v, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $v;
        }

        return $v;
    }
}
