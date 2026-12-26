<?php

namespace App\Support;

/**
 * Тестовый режим из админки: демо на поддомене или показ клиенту.
 * Главный выключатель + отдельные переключатели: оплата без Robokassa, вход без кода из письма, письма в журнал,
 * закрытие сайта для всех IP, кроме списка.
 */
class TestMode
{
    public const KEYS = ['test_on', 'test_ips', 'test_restrict', 'test_pay', 'test_no2fa', 'test_mail_log', 'test_city_dialog'];

    public static function on(): bool
    {
        return SiteSettings::get('test_on') === '1';
    }

    private static function flag(string $k): bool
    {
        return self::on() && SiteSettings::get($k) === '1';
    }

    public static function fakePayments(): bool
    {
        return self::flag('test_pay');
    }

    public static function twoFactorOff(): bool
    {
        return self::flag('test_no2fa');
    }

    public static function mailToLog(): bool
    {
        return self::flag('test_mail_log');
    }

    /** Показывать окно «Ваш город …?» один раз за сессию (для проверки в приватном окне). */
    public static function cityDialog(): bool
    {
        return self::flag('test_city_dialog');
    }

    public static function restrictIps(): bool
    {
        return self::flag('test_restrict');
    }

    /** @return string[] */
    public static function ips(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) SiteSettings::get('test_ips', '')) ?: [])));
    }

    public static function ipAllowed(string $ip): bool
    {
        foreach (self::ips() as $rule) {
            if ($rule === $ip || (str_contains($rule, '/') && \Symfony\Component\HttpFoundation\IpUtils::checkIp($ip, $rule))) {
                return true;
            }
        }

        return false;
    }

    /** Текст полосы вверху сайта в тестовом режиме: свой из админки или стандартный. null — полосу не показывать. */
    public static function bannerText(): ?string
    {
        if (\App\Support\SiteSettings::get('test_banner_on', '1') !== '1') {
            return null;
        }
        $custom = trim((string) \App\Support\SiteSettings::get('test_banner', ''));

        return $custom !== '' ? $custom : self::defaultBanner();
    }

    public static function defaultBanner(): string
    {
        return 'Тестовый режим: данные демонстрационные'.(self::fakePayments() ? ', оплата тестовая' : '');
    }
}
