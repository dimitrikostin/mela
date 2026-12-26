<?php

namespace App\Support;

use App\Models\GeoCity;
use Illuminate\Http\Request;

/**
 * Город посетителя для ссылок «в ваш город» (статьи блога, переход /uslugi/gorod/...).
 * Берём только город, в котором уверены: выбранный посетителем или совпавший с IP. Иначе — и для роботов — город
 * по умолчанию из config('seo.default_city'), чтобы поисковик всегда видел одну и ту же ссылку.
 */
class VisitorCity
{
    /** Слово-заглушка вместо города в адресах: /uslugi/gorod/remont-kvartir, /rabota/gorod */
    public const TOKEN = 'gorod';

    public static function get(?Request $request = null): ?GeoCity
    {
        $request ??= request();

        if (UserAgent::classify($request)['kind'] === 'human') {
            $geo = app(Geo::class);
            $city = $geo->city();
            if ($city && $geo->confirmed()) {
                return $city;
            }
            if ($city && config('slonj.ip_city.enabled')) {
                $row = \App\Models\IpCity::lookup($request->ip());
                if (($row?->confirmed_city_id ?: $row?->geo_city_id) === $city->id) {
                    return $city;
                }
            }
        }

        return self::fallback();
    }

    public static function fallback(): ?GeoCity
    {
        $slug = (string) config('seo.default_city', 'vladimir');

        return $slug !== '' ? GeoCity::where('slug', $slug)->first() : null;
    }

    /** Адрес «связанной страницы» статьи: /uslugi/gorod/... → город посетителя */
    public static function path(?string $path, ?GeoCity $city): ?string
    {
        if (! $path || ! preg_match('~^/(uslugi|rabota)/'.self::TOKEN.'(/|$)~', $path)) {
            return $path;
        }
        if (! $city?->slug) {
            return str_starts_with($path, '/rabota') ? '/vacancies' : '/services';
        }

        return preg_replace('~^/(uslugi|rabota)/'.self::TOKEN.'~', '/$1/'.$city->slug, $path);
    }

    /**
     * Подставляет город в уже очищенный HTML статьи:
     *  - ссылки /uslugi/gorod[/тема] и /rabota/gorod — на город посетителя;
     *  - текст {в городе} — «во Владимире» (если город неизвестен — «в вашем городе»).
     */
    public static function fill(string $html, ?GeoCity $city): string
    {
        if (! str_contains($html, '/'.self::TOKEN) && ! str_contains($html, '{в городе}')) {
            return $html;
        }

        if ($city?->slug) {
            $html = preg_replace('~href="/(uslugi|rabota)/'.self::TOKEN.'(?=[/"?#])~', 'href="/$1/'.$city->slug, $html);
        } else {
            // Города нет даже по умолчанию — ведём в общий каталог
            $html = preg_replace(['~href="/uslugi/'.self::TOKEN.'(?=[/"?#])[^"]*"~', '~href="/rabota/'.self::TOKEN.'(?=[/"?#])[^"]*"~'], ['href="/services"', 'href="/vacancies"'], $html);
        }

        return str_replace('{в городе}', e($city ? $city->inName() : 'в вашем городе'), $html);
    }
}
