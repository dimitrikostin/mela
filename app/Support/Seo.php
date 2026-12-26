<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Мета-теги страницы: title, description, keywords, canonical, robots, OpenGraph, JSON-LD (Schema.org).
 * Страница задаёт свои значения (Seo::set / Seo::page), шаблон app.blade.php выводит их в <head> через Seo::head().
 *
 * Индексируется только основной домен (config seo.host) при выключенном тестовом режиме.
 * Кабинеты, админка, вход, регистрация и служебные адреса — noindex всегда.
 */
class Seo
{
    private static array $d = [];

    /** Адреса, которые не нужны в поиске (дополнительно к robots.txt). */
    public const PRIVATE_PATHS = [
        'admin', 'admin/*', 'cabinet', 'cabinet/*', 'me', 'me/*', 'login', 'logout', 'register', 'register/*', 'forgot-password', 'reset-password/*',
        'two-factor', 'two-factor/*', 'email/*', 'account', 'favorites', 'mailing', 'mailing/*', 'search', 'payments/*', 'nav/*', '_lt/*',
    ];

    public static function set(array $values): void
    {
        self::$d = array_merge(self::$d, $values);
    }

    public static function addJsonLd(array $data): void
    {
        self::$d['jsonld'][] = ['@context' => 'https://schema.org'] + $data;
    }

    /** Тексты главной страницы раздела (home|vacancies|services|requests) с правками из админки. */
    public static function page(string $key): void
    {
        $p = self::pageTexts($key);
        self::set(['title_full' => $p['title'], 'description' => $p['description'], 'keywords' => $p['keywords']]);
    }

    /** @return array{label:string,query:string,title:string,description:string,keywords:string} */
    public static function pageTexts(string $key): array
    {
        $def = (array) config("seo.pages.{$key}", []) + ['label' => $key, 'query' => '', 'title' => '', 'description' => '', 'keywords' => ''];

        foreach (['title', 'description', 'keywords'] as $f) {
            $v = trim((string) SiteSettings::get("seo.{$key}.{$f}", ''));
            if ($v !== '') {
                $def[$f] = $v;
            }
        }

        return $def;
    }

    public static function yandexVerification(): string
    {
        return trim((string) (SiteSettings::get('seo.yandex_verification', '') ?: config('seo.yandex_verification', '')));
    }

    /** Можно ли индексировать этот запрос целиком (домен и режим сайта). */
    public static function indexableHost(?Request $request = null): bool
    {
        $request ??= request();
        $host = strtolower((string) config('seo.host', ''));

        return $host !== '' && strtolower($request->getHost()) === $host && ! TestMode::on();
    }

    /** Основной адрес сайта для canonical и og:url (не домен админки и не dev). */
    public static function base(): string
    {
        $host = (string) config('seo.host', '');

        return $host !== '' ? 'https://'.$host : rtrim((string) config('app.url'), '/');
    }

    /** Описание из произвольного текста: без разметки, одной строкой, до $max знаков по границе слова. */
    public static function text(?string $s, int $max = 160): string
    {
        $s = html_entity_decode(strip_tags((string) $s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = trim((string) preg_replace('/\s+/u', ' ', $s));

        if (mb_strlen($s) <= $max) {
            return $s;
        }

        $cut = mb_substr($s, 0, $max - 1);
        $sp = mb_strrpos($cut, ' ');

        return rtrim($sp > $max * 0.6 ? mb_substr($cut, 0, $sp) : $cut, " ,.;:—-").'…';
    }

    /** Всё для <head>. $title — заголовок страницы из шаблона (как раньше: «Страница — Slonj»). */
    public static function head(?string $title): array
    {
        $request = request();
        $brand = (string) config('app.name');
        $d = self::$d;

        $full = $d['title_full'] ?? null;
        $t = $full ? $full.' — '.$brand : (($d['title'] ?? $title) ? ($d['title'] ?? $title).' — '.$brand : $brand);

        $private = $request->is(...self::PRIVATE_PATHS);
        $index = self::indexableHost($request) && ! $private && empty($d['noindex']);

        // canonical: без меток, сортировки и фильтров; номер страницы списка сохраняем
        $canonical = $d['canonical'] ?? null;
        if (! $canonical && $index) {
            $page = (int) $request->query('page', 1);
            $canonical = self::base().'/'.ltrim($request->path(), '/');
            $canonical = rtrim($canonical, '/') ?: self::base();
            if ($request->path() === '/') {
                $canonical = self::base().'/';
            }
            if ($page > 1) {
                $canonical .= '?page='.$page;
            }
        }

        return [
            'title' => $t,
            'description' => isset($d['description']) ? self::text($d['description'], 200) : null,
            'keywords' => $d['keywords'] ?? null,
            'robots' => $index ? null : 'noindex, nofollow',
            'canonical' => $index ? $canonical : null,
            'og' => $index ? array_filter([
                'og:type' => $d['og_type'] ?? 'website',
                'og:site_name' => $brand,
                'og:locale' => 'ru_RU',
                'og:title' => $full ?: ($d['title'] ?? $title ?? $brand),
                'og:description' => isset($d['description']) ? self::text($d['description'], 200) : null,
                'og:url' => $canonical,
                'og:image' => $d['image'] ?? self::defaultImage(),
            ]) : [],
            'verification' => $index && $request->path() === '/' ? self::yandexVerification() : '',
            'jsonld' => $index ? ($d['jsonld'] ?? []) : [],
        ];
    }

    private static function defaultImage(): ?string
    {
        $u = Logo::url('header');

        if (! $u || str_ends_with(strtolower(parse_url($u, PHP_URL_PATH) ?: ''), '.svg')) {
            return null; // SVG соцсети не показывают
        }

        return Str::startsWith($u, ['http://', 'https://']) ? $u : self::base().'/'.ltrim($u, '/');
    }

    /** Организация и сайт для главной. */
    public static function homeJsonLd(): void
    {
        self::addJsonLd(['@type' => 'Organization', 'name' => config('app.name'), 'url' => self::base().'/', 'logo' => self::defaultImage()]);
        self::addJsonLd(['@type' => 'WebSite', 'name' => config('app.name'), 'url' => self::base().'/']);
    }

    /** Страница вакансии: заголовок с городом и зарплатой, описание, JobPosting. */
    public static function vacancy(\App\Models\Vacancy $v, bool $preview): void
    {
        if ($preview) {
            self::set(['noindex' => true]);

            return;
        }

        $co = $v->company;
        $city = $v->geoCity?->name ?: $co?->city;
        $salary = ($v->salary_from || $v->salary_to) ? $v->salaryText() : null;
        $remote = $v->work_format === 'remote';

        self::set([
            'title' => $v->title.($city && ! $remote ? ', '.$city : ($remote ? ', удалённо' : '')).($salary ? ' — '.$salary : ''),
            'description' => 'Вакансия «'.$v->title.'»'.($co ? ' в компании '.$co->name : '').($city ? ', '.$city : '').'. '
                .($salary ? 'Зарплата '.$salary.'. ' : '').$v->formatLabel().'. '.self::text($v->description, 220),
            'og_type' => 'article',
        ]);

        $types = ['full_time' => 'FULL_TIME', 'part_time' => 'PART_TIME', 'project' => 'CONTRACTOR', 'consultation' => 'CONTRACTOR', 'internship' => 'INTERN'];
        $ld = [
            '@type' => 'JobPosting',
            'title' => $v->title,
            'description' => self::text($v->description, 5000),
            'datePosted' => $v->published_at?->toDateString(),
            'validThrough' => $v->expires_at?->toAtomString(),
            'employmentType' => $types[$v->employment_type] ?? 'OTHER',
            'url' => self::base().'/vacancies/'.rawurlencode($v->slug),
            'directApply' => false,
            'hiringOrganization' => array_filter(['@type' => 'Organization', 'name' => $co?->name, 'sameAs' => $co?->website ?: null]),
        ];
        if ($city && ! $remote) {
            $ld['jobLocation'] = ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $city, 'addressCountry' => 'RU']];
        }
        if ($remote || $v->work_format === 'hybrid') {
            $ld['jobLocationType'] = 'TELECOMMUTE';
            $ld['applicantLocationRequirements'] = ['@type' => 'Country', 'name' => 'Россия'];
        }
        if ($v->salary_from || $v->salary_to) {
            $ld['baseSalary'] = ['@type' => 'MonetaryAmount', 'currency' => $v->currency ?: 'RUB',
                'value' => array_filter(['@type' => 'QuantitativeValue', 'minValue' => $v->salary_from ?: null, 'maxValue' => $v->salary_to ?: null, 'unitText' => 'MONTH'])];
        }
        self::addJsonLd(array_filter($ld, fn ($x) => $x !== null));
    }

    /** Страница услуги: заголовок с городом и ценой, описание, Service. */
    public static function service(\App\Models\ExecutorService $s, $profile, bool $preview): void
    {
        if ($preview) {
            self::set(['noindex' => true]);

            return;
        }

        $place = implode(', ', $s->geoTags());
        $price = $s->price_from_kopecks ? $s->priceLabel() : null;

        self::set([
            'title' => $s->title.($place ? ' — '.$place : '').($price ? ', '.$price : ''),
            'description' => $s->title.($place ? ' ('.$place.')' : '').'. Исполнитель: '.$profile->shownName().'. '.($price ? 'Цена '.$price.'. ' : '').self::text($s->description, 220),
            'og_type' => 'article',
        ]);

        $ld = [
            '@type' => 'Service',
            'name' => $s->title,
            'description' => self::text($s->description, 1000),
            'url' => self::base().'/services/'.rawurlencode($s->slug),
            'serviceType' => $s->category?->name,
            'provider' => ['@type' => 'Person', 'name' => $profile->shownName(), 'url' => self::base().'/executors/'.$profile->id],
            'areaServed' => $s->city?->name ?: ($profile->city ?: null),
        ];
        if ($s->price_from_kopecks) {
            $ld['offers'] = ['@type' => 'Offer', 'priceCurrency' => 'RUB', 'price' => round($s->price_from_kopecks / 100, 2)];
        }
        self::addJsonLd(array_filter($ld, fn ($x) => $x !== null));
    }

    public static function executor($profile, bool $preview): void
    {
        if ($preview) {
            self::set(['noindex' => true]);

            return;
        }

        self::set([
            'title' => $profile->shownName().' — исполнитель'.($profile->city ? ', '.$profile->city : ''),
            'description' => $profile->shownName().': услуги, работы и отзывы'.($profile->city ? ', '.$profile->city : '').'. '.self::text($profile->about, 200),
            'og_type' => 'profile',
        ]);
    }

    public static function serviceRequest(\App\Models\ServiceRequest $r): void
    {
        if (! $r->isOnBoard()) {
            self::set(['noindex' => true]); // в работе, закрытые и свои черновики в поиске не нужны

            return;
        }

        $place = $r->is_remote ? 'удалённо' : ($r->city ?: null);
        self::set([
            'title' => 'Заказ: '.$r->title.($place ? ', '.$place : ''),
            'description' => 'Заказ для исполнителей: '.$r->title.($place ? ' ('.$place.')' : '').'. Бюджет: '.mb_strtolower($r->budgetLabel()).'. '.self::text($r->description, 200),
        ]);
    }
}
