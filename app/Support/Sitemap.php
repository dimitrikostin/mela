<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/** sitemap.xml: публичные страницы и всё, что сейчас опубликовано. Кэш 30 минут. */
class Sitemap
{
    public static function xml(): string
    {
        return Cache::remember('seo.sitemap', 1800, fn () => self::build());
    }

    /** Сбросить карту сайта и счётчики страниц городов (пересоберутся при следующем запросе). */
    public static function flush(): void
    {
        Cache::forget('seo.sitemap');
        Cache::forget('seo.city_counts.vacancies');
        Cache::forget('seo.city_counts.services');
        foreach (array_keys((array) config('seo.service_pages')) as $topic) {
            Cache::forget('seo.city_counts.topic.'.$topic);
        }
    }

    private static function build(): string
    {
        $base = Seo::base();
        $urls = [];
        $add = function (string $path, $lastmod = null, string $freq = 'weekly', string $prio = '0.5') use (&$urls, $base) {
            $urls[] = [$base.$path, $lastmod ? \Illuminate\Support\Carbon::parse($lastmod)->toAtomString() : null, $freq, $prio];
        };

        $add('/', null, 'daily', '1.0');
        $add('/tariffs', null, 'monthly', '0.3');
        $add('/faq', null, 'monthly', '0.3');
        $add('/legal', null, 'monthly', '0.2');
        $add('/obyavleniya', null, 'daily', '0.9');
        \App\Models\Category::where('is_active', true)->with('parent')->get()->each(fn ($c) => $add(
            '/obyavleniya/'.($c->parent ? $c->parent->slug.'/' : '').$c->slug, null, 'daily', $c->parent ? '0.6' : '0.8'));
        \App\Models\Listing::visible()->orderByDesc('published_at')->limit(20000)->get(['number', 'updated_at'])
            ->each(fn ($l) => $add('/ob/'.$l->number, $l->updated_at, 'weekly', '0.6'));

        \App\Models\BlogPost::published()->orderByDesc('published_at')->limit(5000)->get(['slug', 'updated_at'])
            ->each(fn ($p) => $add('/blog/'.$p->slug, $p->updated_at, 'monthly', '0.6'));
        if (\App\Models\BlogPost::published()->exists()) {
            $add('/blog', null, 'weekly', '0.5');
            $used = \App\Models\BlogPost::published()->whereNotNull('blog_category_id')->distinct()->pluck('blog_category_id');
            \App\Models\BlogCategory::whereIn('id', $used)->orWhereIn('id', \App\Models\BlogCategory::whereIn('id', $used)->whereNotNull('parent_id')->pluck('parent_id'))
                ->get(['slug'])->each(fn ($c) => $add('/blog/razdel/'.$c->slug, null, 'weekly', '0.4'));
        }

        $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as [$loc, $mod, $freq, $prio]) {
            $out .= '<url><loc>'.htmlspecialchars($loc, ENT_XML1).'</loc>'.($mod ? '<lastmod>'.$mod.'</lastmod>' : '')
                .'<changefreq>'.$freq.'</changefreq><priority>'.$prio.'</priority></url>'."\n";
        }

        return $out.'</urlset>'."\n";
    }
}
