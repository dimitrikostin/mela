<?php

namespace App\Support;

use App\Models\User;

/**
 * Режим dev-платежей: сайт открыт всем, но оплачивать могут только пользователи из списка (по e-mail).
 * Остальные видят «Онлайн-оплата пока недоступна». Тестовые или реальные платежи — по настройке Robokassa.
 */
class PayWhitelist
{
    public static function on(): bool
    {
        return SiteSettings::get('pay_whitelist_on') === '1';
    }

    /** @return string[] e-mail в нижнем регистре */
    public static function emails(): array
    {
        $list = preg_split('/[\s,;]+/', mb_strtolower((string) SiteSettings::get('pay_whitelist', ''))) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $list), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))));
    }

    public static function allows(?User $user): bool
    {
        return $user !== null && in_array(mb_strtolower((string) $user->email), self::emails(), true);
    }

    /** Может ли этот пользователь платить сейчас (с учётом режима). */
    public static function canPay(?User $user): bool
    {
        return ! self::on() || self::allows($user);
    }
}
