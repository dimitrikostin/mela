<?php

namespace App\Support;

use App\Models\BlogPost;
use App\Models\ExecutorService;
use App\Models\GeoCity;
use App\Models\Vacancy;
use Illuminate\Support\Facades\Cache;

/**
 * Блог: есть ли статьи (иначе пункт «Блог» не показывается) и «связанная страница» статьи.
 *
 * Связанная страница — не голая ссылка с ключевым словом, а полезный блок в конце статьи: название страницы
 * её же естественным заголовком («Работа во Владимире — свежие вакансии») и 3–4 живых объявления с неё.
 * Для поисковика это тематическая внутренняя ссылка, для читателя — следующий шаг; ничего скрытого и повторяющегося.
 */
class Blog
{
    public static function hasPosts(): bool
    {
        return Cache::remember('blog.has_posts', 600, fn () => BlogPost::published()->exists());
    }

    public static function flush(): void
    {
        Cache::forget('blog.has_posts');
        Sitemap::flush();
    }

    /** Подсказки для поля «Связанная страница» в админке: разделы и страницы городов. @return array<string,string> путь → название */
    public static function targetOptions(): array
    {
        $out = ['/vacancies' => 'Вакансии — все', '/services' => 'Услуги — каталог', '/requests' => 'Заявки — доска'];
        // Город посетителя: подставляется при показе статьи (App\Support\VisitorCity)
        $out['/rabota/gorod'] = 'Работа — в городе посетителя';
        $out['/uslugi/gorod'] = 'Услуги — в городе посетителя';
        foreach ((array) config('seo.service_pages') as $key => $t) {
            $out['/uslugi/gorod/'.$key] = $t['name'].' — в городе посетителя';
        }
        foreach (GeoCity::whereNotNull('slug')->orderByDesc('is_center')->orderBy('name')->limit(400)->get(['name', 'name_in', 'slug']) as $c) {
            $out['/rabota/'.$c->slug] = 'Работа '.$c->inName();
            $out['/uslugi/'.$c->slug] = 'Услуги '.$c->inName();
        }
        foreach ((array) config('seo.service_pages') as $key => $t) {
            $out['/uslugi/vladimir/'.$key] = $t['name'].' во Владимире';
        }

        return $out;
    }

    /** Допустимый путь связанной страницы: только этот сайт, только публичные разделы. */
    public static function validTarget(?string $path): bool
    {
        return $path === null || $path === '' || (bool) preg_match('#^/(vacancies|services|requests|rabota/[a-z0-9-]+|uslugi/[a-z0-9-]+(/[a-z0-9-]+)?)$#', $path);
    }

    /**
     * Блок «связанная страница»: заголовок, ссылка, до 4 объявлений.
     *
     * @return array{url:string,title:string,lead:string,items:array<int,array{title:string,url:string,sub:?string}>}|null
     */
    public static function target(?string $path): ?array
    {
        if (! $path || ! self::validTarget($path)) {
            return null;
        }

        return Cache::remember('blog.target.'.md5($path), 600, function () use ($path) {
            $seg = explode('/', trim($path, '/'));
            $vac = fn ($q) => $q->with('company')->latest('published_at')->limit(4)->get()
                ->map(fn ($v) => ['title' => $v->title, 'url' => \App\Support\LegacyRoute::url('vacancies.show', $v->slug), 'sub' => trim(($v->company?->name ?? '').(($v->salary_from || $v->salary_to) ? ' · '.$v->salaryText() : ''), ' ·')])->all();
            $srv = fn ($q) => $q->with('profile')->latest('listed_at')->limit(4)->get()
                ->map(fn ($s) => ['title' => $s->title, 'url' => \App\Support\LegacyRoute::url('services.show', $s->slug), 'sub' => trim(($s->profile?->shownName() ?? '').($s->price_from_kopecks ? ' · '.$s->priceLabel() : ''), ' ·')])->all();

            if ($seg[0] === 'rabota' || $seg[0] === 'uslugi') {
                $city = GeoCity::where('slug', $seg[1] ?? '')->first();
                if (! $city) {
                    return null;
                }
                if ($seg[0] === 'rabota') {
                    $items = $vac(Vacancy::published()->where(fn ($w) => $w->where('city_id', $city->id)->orWhere('work_format', 'remote')));

                    return ['url' => $path, 'title' => 'Работа '.$city->inName().' — свежие вакансии', 'lead' => 'Вакансии от прямых работодателей: отклик на сайте компании.', 'items' => $items];
                }
                $q = ExecutorService::published()->whereRaw('('.CityPages::SERVICE_CITY_SQL.' = ? or executor_services.is_remote)', [$city->id]);
                $topic = $seg[2] ?? null;
                if ($topic) {
                    $q->whereIn('service_category_id', CityPages::topicCategoryIds($topic) ?: ['-']);
                }
                $name = $topic ? (string) config("seo.service_pages.{$topic}.name", 'Услуги') : 'Услуги';

                return ['url' => $path, 'title' => $name.' '.$city->inName(), 'lead' => 'Частные мастера и специалисты: цены, отзывы, связь в чате.', 'items' => $srv($q)];
            }

            return match ($seg[0]) {
                'vacancies' => ['url' => $path, 'title' => 'Свежие вакансии', 'lead' => 'Вакансии от прямых работодателей.', 'items' => $vac(Vacancy::published())],
                'services' => ['url' => $path, 'title' => 'Услуги мастеров и специалистов', 'lead' => 'Каталог исполнителей: цены, отзывы, связь в чате.', 'items' => $srv(ExecutorService::published())],
                default => ['url' => $path, 'title' => 'Заявки заказчиков', 'lead' => 'Свежие задачи от заказчиков: откликайтесь и находите клиентов.', 'items' => []],
            };
        });
    }
}
