<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Простые настройки сайта «ключ — значение» (режим техработ и т.п.). Кэшируются, чтобы не ходить в базу на каждый запрос. */
class SiteSettings
{
    private const CACHE_KEY = 'site_settings.all';

    public static function all(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, 300, fn () => DB::table('site_settings')->pluck('value', 'key')->all());
        } catch (\Throwable) {
            return [];
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::all()[$key] ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        DB::table('site_settings')->upsert([['key' => $key, 'value' => $value, 'created_at' => now(), 'updated_at' => now()]], ['key'], ['value', 'updated_at']);
        Cache::forget(self::CACHE_KEY);
    }

    /** Показывать ли посетителям выбор цветовой темы (по умолчанию да). Если выключено, все видят первую включённую тему. */
    /** Все объявления по всей России для всех посетителей (переключатель в «Города и регионы»); выключено — сначала регион посетителя */
    public static function geoAll(): bool
    {
        return self::get('geo_all', '0') === '1';
    }

    public static function themePickerOn(): bool
    {
        return self::get('theme_picker', '1') !== '0';
    }

    /** Сроки из админки (Админка → Тарифы): подставляются в config при старте приложения. */
    public static function applyTerms(): void
    {
        $all = self::all();
        $v = (int) ($all['vacancy_days'] ?? 0);
        if ($v >= 1 && $v <= 365) {
            config(['slonj.vacancy_days' => $v, 'slonj.hold_days.plan' => $v]);
        }
        $e = (int) ($all['service_period_days'] ?? 0);
        if ($e >= 1 && $e <= 365) {
            config(['slonj.executor.period_days' => $e]);
        }
    }

    // ---- Режим техработ ----

    public static function maintenanceOn(): bool
    {
        return self::get('maintenance_on') === '1';
    }

    /** @return string[] */
    public static function maintenanceIps(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) self::get('maintenance_ips', '')) ?: [])));
    }

    public static function maintenanceUntil(): ?\Carbon\Carbon
    {
        $v = self::get('maintenance_until');

        return $v ? \Carbon\Carbon::parse($v) : null;
    }

    public static function maintenanceImageUrl(): ?string
    {
        $path = self::get('maintenance_image');

        return $path ? \Illuminate\Support\Facades\Storage::disk(config('slonj.media.disk'))->url($path) : null;
    }

    public static function maintenanceShowUntil(): bool
    {
        return self::get('maintenance_show_until', '1') !== '0';
    }

    public static function ipAllowed(string $ip): bool
    {
        return self::ipInRules($ip, self::maintenanceIps());
    }

    /** @param string[] $rules адреса и сети вида 192.168.0.0/24 */
    public static function ipInRules(string $ip, array $rules): bool
    {
        foreach ($rules as $rule) {
            if ($rule === $ip || (str_contains($rule, '/') && \Symfony\Component\HttpFoundation\IpUtils::checkIp($ip, $rule))) {
                return true;
            }
        }

        return false;
    }

    // ---- Вход в админку: отдельный домен и разрешённые IP ----

    /** Домен админки (например admin.мела.рф). Пусто — админка открывается на любом домене сайта. .env ADMIN_HOST важнее настройки. */
    public static function adminHost(): string
    {
        $h = (string) (config('slonj.admin_host') ?: self::get('admin_host', ''));

        return strtolower(trim(preg_replace('~^https?://~i', '', $h), " /\t\n\r"));
    }

    /** @return string[] IP и сети, с которых открывается админка (пусто — с любых). .env ADMIN_IPS добавляется к списку. */
    public static function adminIps(): array
    {
        $raw = (string) self::get('admin_ips', '').' '.(string) config('slonj.admin_ips', '');

        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,;]+/', $raw) ?: []))));
    }

    public static function adminIpAllowed(string $ip): bool
    {
        $rules = self::adminIps();

        return $rules === [] || self::ipInRules($ip, $rules);
    }

    /** Запрос пришёл на домен админки (если он задан). */
    public static function onAdminHost(?\Illuminate\Http\Request $request = null): bool
    {
        $host = self::adminHost();
        $request ??= request();

        return $host !== '' && strtolower($request->getHost()) === $host;
    }

    // ---- Сайт-заглушка («скоро запуск») ----

    public static function comingSoonOn(): bool
    {
        return self::get('coming_soon_on') === '1';
    }

    /** @return string[] */
    public static function comingSoonIps(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) self::get('coming_soon_ips', '')) ?: [])));
    }
}
