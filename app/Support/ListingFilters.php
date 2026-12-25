<?php

namespace App\Support;

use App\Models\Category;
use App\Models\City;
use Illuminate\Database\Eloquent\Builder;

/**
 * Единые фильтры каталога: используются в поиске, сохранённых поисках и счётчиках.
 *
 * Параметры (как в URL): q, category, where, min, max, condition, photo, delivery, sort
 *   where: '' — текущий город посетителя, 'all' — вся страна, '<slug>' — конкретный город
 */
class ListingFilters
{
    public const DEFAULTS = [
        'q' => '', 'category' => '', 'where' => '', 'min' => '', 'max' => '',
        'condition' => '', 'photo' => false, 'delivery' => false, 'sort' => 'new',
    ];

    public static function apply(Builder $query, array $p, ?int $sessionCityId): Builder
    {
        $p += self::DEFAULTS;

        $cat = $p['category'] ? Category::findBySlugCached($p['category']) : null;
        $cityId = static::cityId($p['where'], $sessionCityId);

        $query->search($p['q'])
            ->when($cat, fn ($q) => $q->whereIn('category_id', $cat->selfAndDescendantIds()))
            ->when($cityId, fn ($q) => $q->where('city_id', $cityId))
            ->when(is_numeric($p['min']), fn ($q) => $q->where('price', '>=', (float) $p['min']))
            ->when(is_numeric($p['max']), fn ($q) => $q->where('price', '<=', (float) $p['max']))
            ->when(in_array($p['condition'], ['new', 'used'], true), fn ($q) => $q->where('condition', $p['condition']))
            ->when($p['delivery'], fn ($q) => $q->where('delivery', true))
            ->when($p['photo'], fn ($q) => $q->whereExists(fn ($e) => $e->selectRaw('1')
                ->from('listing_images')->whereColumn('listing_images.listing_id', 'listings.id')
                ->where('listing_images.status', 'ready')));

        return $query;
    }

    public static function sort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'cheap' => $query->orderByRaw('price ASC NULLS LAST')->orderByDesc('listings.id'),
            'expensive' => $query->orderByRaw('price DESC NULLS LAST')->orderByDesc('listings.id'),
            'popular' => $query->orderByDesc('views')->orderByDesc('listings.id'),
            default => $query->ranked(),
        };
    }

    public static function cityId(string $where, ?int $sessionCityId): ?int
    {
        return match ($where) {
            'all' => null,
            '' => $sessionCityId,
            default => static::citySlugToId($where),
        };
    }

    private static array $cityIds = [];

    private static function citySlugToId(string $slug): ?int
    {
        return self::$cityIds[$slug] ??= City::where('slug', $slug)->value('id');
    }

    /** Только непустые/нестандартные параметры — для URL и сохранения */
    public static function compact(array $p): array
    {
        return collect($p)->only(array_keys(self::DEFAULTS))
            ->reject(fn ($v, $k) => $v === self::DEFAULTS[$k] || $v === null)
            ->map(fn ($v) => is_bool($v) ? (int) $v : $v)
            ->all();
    }
}
