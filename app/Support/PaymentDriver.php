<?php

namespace App\Support;

/**
 * Каким способом сейчас принимаются оплаты: fake (тестовая кнопка), robokassa или disabled.
 * Выбирается при загрузке: Robokassa включена в админке → robokassa; тестовый режим с «Оплатой без Robokassa» → fake.
 */
class PaymentDriver
{
    public static function name(): string
    {
        return (string) config('services.payments.driver');
    }

    /** Можно ли сейчас что-то оплатить онлайн. */
    public static function online(): bool
    {
        return in_array(self::name(), ['fake', 'robokassa'], true);
    }

    public static function robokassa(): bool
    {
        return self::name() === 'robokassa';
    }
}
