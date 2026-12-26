<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Разрешает только российские почтовые адреса: зоны .ru, .su, .рф и перечисленные в config('мела.рф_email.domains'). */
class RuEmail implements ValidationRule
{
    public static function isRussian(string $email): bool
    {
        $domain = mb_strtolower(trim((string) substr((string) strrchr($email, '@'), 1)));

        if ($domain === '' || ! str_contains($domain, '.')) {
            return false;
        }

        if (function_exists('idn_to_ascii') && preg_match('/[^\x00-\x7F]/', $domain)) {
            $domain = idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $domain;
        }

        $tld = substr($domain, strrpos($domain, '.') + 1);

        // Списки правятся в админке («Почтовые домены»); пока не менялись, берутся из config('мела.рф_email')
        if (in_array($tld, \App\Support\MailDomains::get('tlds'), true)) {
            return true;
        }

        if (\App\Support\MailDomains::matches($domain, 'domains')) {
            return true;
        }

        return false;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isRussian((string) $value)) {
            $fail('Регистрация доступна только с российской почтой (адрес в зоне .ru, .рф или .su). Укажите другой email.');
        }
    }
}
