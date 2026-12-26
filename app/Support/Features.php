<?php

namespace App\Support;

/**
 * Выключатели функций из админки («Функции сайта»). По умолчанию всё выключено:
 * подписки и рекуррентные платежи, промокоды, платный приоритет вакансий. Данные и настройки при выключении не удаляются,
 * поэтому позже функцию можно просто включить.
 */
class Features
{
    public const KEYS = [
        'subscriptions' => 'feature_subscriptions',
        'promo' => 'feature_promo',
        'priority' => 'feature_priority',
    ];

    public static function subscriptions(): bool
    {
        return SiteSettings::get(self::KEYS['subscriptions']) === '1';
    }

    /** Платное приоритетное размещение вакансий. */
    public static function priority(): bool
    {
        return SiteSettings::get(self::KEYS['priority']) === '1';
    }

    public static function promo(): bool
    {
        return SiteSettings::get(self::KEYS['promo']) === '1';
    }
}
