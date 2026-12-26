<?php

namespace App\Http\Middleware;

use App\Models\IpCity;
use App\Services\IpCityService;
use App\Support\SiteSettings;
use App\Support\TestMode;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Перенаправление посетителей из других стран на указанный адрес (настраивается в админке, раздел «Доступ по странам»).
 * Страна берётся из заголовка прокси/CDN (CF-IPCountry, X-Country-Code, GEOIP2_COUNTRY_CODE), иначе из ответа DaData по IP.
 * Не затрагивает: админку и администраторов, вход, платёжные уведомления, поисковых роботов, закрытые и частные адреса.
 */
class GeoRedirect
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            if ($url = $this->target($request)) {
                $k = 'georedirect.'.now()->format('Ymd');
                Cache::add($k, 0, now()->addDays(3));
                Cache::increment($k);

                return redirect()->away($url, 302);
            }
        } catch (Throwable $e) {
            report($e); // сбой определения страны не должен закрывать сайт
        }

        return $next($request);
    }

    private function target(Request $request): ?string
    {
        if (SiteSettings::get('geo_redirect_on') !== '1' || app()->runningInConsole() || TestMode::on()) {
            return null;
        }

        $url = (string) SiteSettings::get('geo_redirect_url', '');
        $allowed = array_filter(array_map('trim', explode(',', strtoupper((string) SiteSettings::get('geo_allowed', 'RU')))));

        if ($url === '' || ! $allowed || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        if (parse_url($url, PHP_URL_HOST) === $request->getHost()) {
            return null; // не уводим на самого себя
        }

        if ($request->is('admin', 'admin/*', 'login', 'logout', 'livewire*', 'up', 'payments/*', '_lt/*', 'robots.txt', 'sitemap*', 'storage/*', 'build/*', 'css/*', 'js/*', 'favicon*')) {
            return null;
        }

        if ($request->user()?->isAdmin()) {
            return null;
        }

        $ip = (string) $request->ip();
        if (! IpCityService::isPublicIp($ip) || in_array($ip, SiteSettings::maintenanceIps(), true)) {
            return null;
        }

        // Поисковые роботы: иначе сайт выпадет из выдачи
        if (preg_match('/yandex|googlebot|google-inspectiontool|bingbot|mail\.ru|duckduck|baiduspider|applebot|telegrambot|vkshare|whatsapp/i', (string) $request->userAgent())) {
            return null;
        }

        $country = $this->country($request, $ip);

        if ($country === null) {
            return SiteSettings::get('geo_redirect_unknown') === '1' ? $url : null;
        }

        return in_array($country, $allowed, true) ? null : $url;
    }

    private function country(Request $request, string $ip): ?string
    {
        foreach ([$request->header('CF-IPCountry'), $request->header('X-Country-Code'), $request->server('GEOIP2_COUNTRY_CODE'), $request->server('GEOIP_COUNTRY_CODE')] as $v) {
            $v = strtoupper(trim((string) $v));

            if (preg_match('/^[A-Z]{2}$/', $v) && $v !== 'XX' && $v !== 'T1') {
                return $v;
            }
        }

        if (! IpCityService::enabled()) {
            return null;
        }

        $row = IpCity::lookup($ip) ?? app(IpCityService::class)->ensure($ip);

        return $row && $row->found && $row->country_iso ? strtoupper($row->country_iso) : null;
    }
}
