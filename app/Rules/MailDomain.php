<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Cache;

/** Домен почты должен существовать и принимать почту: отсекает опечатки и несуществующие «двойники» вроде gmail.ru. */
class MailDomain implements ValidationRule
{
    public static function domain(string $email): string
    {
        $domain = mb_strtolower(trim((string) substr((string) strrchr($email, '@'), 1)));

        if (function_exists('idn_to_ascii') && preg_match('/[^\x00-\x7F]/', $domain)) {
            $domain = idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $domain;
        }

        return $domain;
    }

    public static function isBlocked(string $domain): bool
    {
        return \App\Support\MailDomains::matches($domain, 'blocked');
    }

    public static function acceptsMail(string $domain): bool
    {
        if (! config('мела.рф_email.check_dns', true) || ! function_exists('checkdnsrr')) {
            return true;
        }

        return Cache::remember('mail-domain:'.$domain, now()->addHours(12), function () use ($domain) {
            // Только MX: у припаркованных доменов-опечаток (gail.ru и т. п.) часто есть адрес сайта (A), но нет почтового сервера
            return checkdnsrr($domain.'.', 'MX');
        });
    }

    /** Популярные почтовые сервисы: домен, отличающийся от них на одну-две буквы, почти наверняка опечатка. */
    private const POPULAR = ['mail.ru', 'yandex.ru', 'ya.ru', 'bk.ru', 'list.ru', 'inbox.ru', 'internet.ru', 'rambler.ru', 'yandex.com', 'gmail.com'];

    /** Настоящие домены, похожие на популярные: не считаем опечаткой. */
    private const REAL = ['yandex.by', 'yandex.kz', 'yandex.ua', 'yandex.uz', 'narod.ru', 'rambler.ua', 'mail.ua'];

    /** Похожий популярный домен, если $domain похож на опечатку в нём (gail.ru → mail.ru, yandex.ry → yandex.ru). */
    public static function typoOf(string $domain): ?string
    {
        if (in_array($domain, self::POPULAR, true) || in_array($domain, self::REAL, true) || in_array($domain, (array) config('мела.рф_email.typo_ignore', []), true)) {
            return null;
        }
        foreach (self::POPULAR as $p) {
            if (strlen($p) < 7) {
                continue; // ya.ru, bk.ru: слишком короткие, похожих настоящих доменов много (ok.ru, sk.ru)
            }
            $limit = strlen($p) >= 9 ? 2 : 1;
            if ((abs(strlen($p) - strlen($domain)) <= $limit && levenshtein($domain, $p) <= $limit) || self::swapped($domain, $p)) {
                return $p;
            }
        }

        return null;
    }

    /** Две соседние буквы переставлены: mial.ru ↔ mail.ru */
    private static function swapped(string $a, string $b): bool
    {
        if (strlen($a) !== strlen($b) || $a === $b) {
            return false;
        }
        $diff = [];
        for ($i = 0; $i < strlen($a); $i++) {
            if ($a[$i] !== $b[$i]) {
                $diff[] = $i;
            }
        }

        return count($diff) === 2 && $diff[1] === $diff[0] + 1 && $a[$diff[0]] === $b[$diff[1]] && $a[$diff[1]] === $b[$diff[0]];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $domain = self::domain((string) $value);
        if ($domain !== '' && ($typo = self::typoOf($domain))) {
            $local = strstr((string) $value, '@', true);
            $fail("Похоже, в адресе опечатка: возможно, вы имели в виду {$local}@{$typo}? Проверьте домен после @.");

            return;
        }

        if ($domain === '' || self::isBlocked($domain) || ! self::acceptsMail($domain)) {
            $fail('Такого почтового адреса не существует: проверьте домен после @. Например, у Google почта на gmail.com, а не gmail.ru.');
        }
    }
}
