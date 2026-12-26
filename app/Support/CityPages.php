<?php

namespace App\Support;

use App\Models\GeoCity;
use App\Models\Vacancy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Страницы городов под запросы «работа во Владимире…» (/rabota/{slug}) и «услуги во Владимире», «специалист Владимир» (/uslugi/{slug}).
 * В поиск и карту сайта попадают только города, где есть опубликованные объявления на месте (не только удалённые):
 * пустая страница города для поисковика — малополезная.
 */
class CityPages
{
    /** Город услуги: своё место услуги, а если его не задано — город исполнителя. Только удалённая услуга — без города. */
    public const SERVICE_CITY_SQL = '(case when (executor_services.is_remote or executor_services.city_id is not null) then executor_services.city_id
        else (select zp.city_id from executor_profiles zp where zp.id = executor_services.executor_profile_id) end)';

    /** @return array<string,int> id города → число опубликованных объявлений на месте; $type: vacancies | services */
    public static function counts(string $type = 'vacancies'): array
    {
        return Cache::remember('seo.city_counts.'.$type, 600, function () use ($type) {
            $rows = $type === 'services'
                ? \Illuminate\Support\Facades\DB::query()
                    ->fromSub(\App\Models\ExecutorService::published()->selectRaw(self::SERVICE_CITY_SQL.' as cid')->toBase(), 'x')
                    ->whereNotNull('cid')->selectRaw('cid, count(*) as c')->groupBy('cid')->get()
                : Vacancy::published()->whereNotNull('city_id')->where('work_format', '!=', 'remote')
                    ->selectRaw('city_id as cid, count(*) as c')->groupBy('city_id')->get();

            return $rows->mapWithKeys(fn ($r) => [(string) $r->cid => (int) $r->c])->all();
        });
    }

    public static function localCount(string $cityId, string $type = 'vacancies'): int
    {
        return self::counts($type)[$cityId] ?? 0;
    }

    /** Города с объявлениями для ссылок «… по городам»: больше объявлений — выше. */
    public static function links(int $limit = 30, string $type = 'vacancies'): Collection
    {
        $counts = self::counts($type);
        if (! $counts) {
            return collect();
        }
        arsort($counts);
        $ids = array_slice(array_keys($counts), 0, $limit);

        return GeoCity::whereIn('id', $ids)->whereNotNull('slug')->get(['id', 'name', 'name_in', 'slug'])
            ->sortByDesc(fn ($c) => $counts[$c->id] ?? 0)->values()
            ->each(fn ($c) => $c->setAttribute('vacancies', $counts[$c->id] ?? 0));
    }

    /** @return Collection<int, GeoCity> все города с объявлениями — для sitemap */
    public static function forSitemap(string $type = 'vacancies'): Collection
    {
        $ids = array_keys(str_starts_with($type, 'topic:') ? self::topicCounts(substr($type, 6)) : self::counts($type));

        return $ids ? GeoCity::whereIn('id', $ids)->whereNotNull('slug')->get(['id', 'slug']) : collect();
    }

    public static function seo(GeoCity $city, int $local): void
    {
        $in = $city->inName();
        $name = $city->name;
        $n = $local > 0 ? ' — '.$local.' '.self::plural($local, 'вакансия', 'вакансии', 'вакансий').' '.$in : '';

        Seo::set([
            'title_full' => 'Работа '.$in.' — свежие вакансии от прямых работодателей',
            'description' => 'Работа '.$in.': свежие вакансии от прямых работодателей с зарплатой и графиком'.$n.', а также удалённая работа. Отклик на сайте работодателя, без посредников.',
            'keywords' => 'работа '.mb_strtolower($in).', вакансии '.mb_strtolower($name).', работа '.mb_strtolower($name).' свежие вакансии, работа от прямых работодателей '.mb_strtolower($name),
            'noindex' => $local === 0, // вакансий на месте нет — в поиск не отдаём
        ]);
    }

    /** @return array<int,string> id категорий страницы «услуга + город» (категория верхнего уровня — со всеми подкатегориями) */
    public static function topicCategoryIds(string $topic): array
    {
        $names = (array) config("seo.service_pages.{$topic}.categories", []);
        if (! $names) {
            return [];
        }

        return Cache::remember('seo.topic_cats.'.$topic, 600, function () use ($names) {
            $lower = array_map(fn ($n) => mb_strtolower($n), $names);
            $found = \App\Models\ServiceCategory::where('is_active', true)
                ->whereIn(\Illuminate\Support\Facades\DB::raw('lower(name)'), $lower)->get(['id', 'parent_id']);
            $roots = $found->whereNull('parent_id')->pluck('id')->all();
            $children = $roots ? \App\Models\ServiceCategory::where('is_active', true)->whereIn('parent_id', $roots)->pluck('id')->all() : [];

            return array_values(array_unique(array_map('strval', [...$found->pluck('id')->all(), ...$children])));
        });
    }

    /** @return array<string,int> id города → число услуг темы на месте */
    public static function topicCounts(string $topic): array
    {
        $ids = self::topicCategoryIds($topic);
        if (! $ids) {
            return [];
        }

        return Cache::remember('seo.city_counts.topic.'.$topic, 600, fn () => \Illuminate\Support\Facades\DB::query()
            ->fromSub(\App\Models\ExecutorService::published()->whereIn('service_category_id', $ids)->selectRaw(self::SERVICE_CITY_SQL.' as cid')->toBase(), 'x')
            ->whereNotNull('cid')->selectRaw('cid, count(*) as c')->groupBy('cid')->get()
            ->mapWithKeys(fn ($r) => [(string) $r->cid => (int) $r->c])->all());
    }

    /** Темы с услугами в этом городе — для ссылок на странице «Услуги в городе». @return array<string, array{name:string,count:int}> */
    public static function topicsFor(string $cityId): array
    {
        $out = [];
        foreach ((array) config('seo.service_pages') as $key => $t) {
            $n = self::topicCounts($key)[$cityId] ?? 0;
            if ($n > 0) {
                $out[$key] = ['name' => $t['name'], 'count' => $n];
            }
        }

        return $out;
    }

    public static function seoTopic(GeoCity $city, string $topic, int $local): void
    {
        $t = (array) config("seo.service_pages.{$topic}");
        $fill = fn (string $s) => strtr($s, ['{in}' => $city->inName(), '{city}' => mb_strtolower($city->name)]);

        Seo::set([
            'title_full' => $fill($t['title']),
            'description' => $fill($t['description']),
            'keywords' => $fill($t['keywords']),
            'noindex' => $local === 0,
        ]);
    }

    public static function seoServices(GeoCity $city, int $local): void
    {
        $in = $city->inName();
        $name = $city->name;
        $n = $local > 0 ? ' — '.$local.' '.self::plural($local, 'предложение', 'предложения', 'предложений') : '';

        Seo::set([
            'title_full' => 'Услуги '.$in.' — частные мастера и специалисты',
            'description' => 'Услуги '.$in.': частные мастера и специалисты'.$n.'. Ремонт, мастер на дом, электрики, сантехники, репетиторы, IT и другие услуги с ценами и отзывами. Связь с исполнителем в чате.',
            'keywords' => 'услуги '.mb_strtolower($name).', услуги '.mb_strtolower($in).', специалист '.mb_strtolower($name).', частные мастера '.mb_strtolower($name).', найти исполнителя '.mb_strtolower($name),
            'noindex' => $local === 0,
        ]);
    }

    public static function plural(int $n, string $one, string $few, string $many): string
    {
        $m10 = $n % 10;
        $m100 = $n % 100;

        return $m10 === 1 && $m100 !== 11 ? $one : ($m10 >= 2 && $m10 <= 4 && ($m100 < 10 || $m100 >= 20) ? $few : $many);
    }

    /**
     * Пустая страница города (вакансий или услуг здесь нет): что показать вместо «Ничего не найдено».
     * Адрес не меняется и не перенаправляется — страница копит вес и откроется для поиска с первым объявлением.
     * fallback — свежие объявления области (или всей России), articles — статьи блога про этот город и тему.
     */
    public static function emptyHelp(GeoCity $city, string $kind = 'vacancies', ?string $topic = null): array
    {
        return Cache::remember("city.empty.{$kind}.{$city->id}.".($topic ?? '-'), 600, function () use ($city, $kind, $topic) {
            $regionIds = $city->geo_region_id ? GeoCity::where('geo_region_id', $city->geo_region_id)->pluck('id')->all() : [];
            $regionName = (string) ($city->region?->name ?? '');

            if ($kind === 'vacancies') {
                $base = fn () => Vacancy::published()->with(['company.type', 'category', 'geoCity'])->orderByDesc('published_at')->limit(6);
                $near = $regionIds ? $base()->whereIn('city_id', $regionIds)->get() : collect();
                $items = $near->isNotEmpty() ? $near : $base()->get();
                $title = $near->isNotEmpty() ? 'Вакансии рядом'.($regionName ? ': '.$regionName : '') : 'Свежие вакансии в других городах';
                $prefixes = ['/rabota/'.$city->slug, '/rabota/gorod', '/rabota', '/vacancies'];
            } else {
                $cats = $topic ? self::topicCategoryIds($topic) : [];
                $base = fn () => \App\Models\ExecutorService::published()->with(['profile', 'category', 'city'])
                    ->when($topic, fn ($q) => $q->whereIn('service_category_id', $cats ?: ['-']))
                    ->orderByRaw('listed_at desc nulls last')->limit(6);
                $near = $regionIds ? $base()->whereRaw(...\App\Models\ExecutorService::zoneCondition($regionIds))->get() : collect();
                $items = $near->isNotEmpty() ? $near : $base()->get();
                $title = $near->isNotEmpty() ? 'Исполнители рядом'.($regionName ? ': '.$regionName : '') : 'Исполнители из других городов (многие работают удалённо)';
                $prefixes = array_values(array_filter([$topic ? '/uslugi/'.$city->slug.'/'.$topic : null, $topic ? '/uslugi/gorod/'.$topic : null,
                    '/uslugi/'.$city->slug, '/uslugi/gorod', '/uslugi', '/services']));
            }

            // Статьи: сначала про этот город и тему, потом общие по разделу
            $articles = collect();
            foreach ($prefixes as $p) {
                if ($articles->count() >= 3) {
                    break;
                }
                $found = \App\Models\BlogPost::published()
                    ->where(fn ($q) => $q->where('target_path', $p)->orWhere('target_path', 'like', $p.'/%'))
                    ->whereNotIn('id', $articles->pluck('id')->all() ?: ['-'])
                    ->orderByDesc('published_at')->limit(3 - $articles->count())->get();
                $articles = $articles->concat($found);
            }

            return ['items' => $items, 'title' => $title, 'articles' => $articles];
        });
    }
}
