<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    protected $fillable = ['parent_id', 'name', 'slug', 'icon', 'sort'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort')->orderBy('name');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /** Дерево категорий (корни + дети) из кэша */
    public static function tree(): Collection
    {
        return Cache::remember('categories:tree', now()->addHours(6), fn () => static::query()
            ->whereNull('parent_id')
            ->with('children')
            ->orderBy('sort')->orderBy('name')
            ->get());
    }

    /** Число активных объявлений по корневым категориям (с учётом подкатегорий) */
    public static function counts(): array
    {
        return Cache::remember('categories:counts', now()->addMinutes(10), function () {
            return Listing::active()
                ->join('categories', 'categories.id', '=', 'listings.category_id')
                ->selectRaw('coalesce(categories.parent_id, categories.id) as root_id, count(*) as cnt')
                ->groupBy('root_id')
                ->pluck('cnt', 'root_id')
                ->all();
        });
    }

    public static function findBySlugCached(string $slug): ?self
    {
        foreach (static::tree() as $root) {
            if ($root->slug === $slug) {
                return $root;
            }
            foreach ($root->children as $child) {
                if ($child->slug === $slug) {
                    return $child;
                }
            }
        }

        return null;
    }

    /** Иконка корневой категории (из кэша дерева, без доп. запросов) */
    public static function rootIcon(?Category $category): string
    {
        if (! $category) {
            return '📦';
        }

        return static::tree()->firstWhere('id', $category->parent_id ?? $category->id)?->icon ?? '📦';
    }

    /** ID самой категории и всех её подкатегорий */
    public function selfAndDescendantIds(): array
    {
        return [$this->id, ...$this->children()->pluck('id')->all()];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('categories:tree'));
        static::deleted(fn () => Cache::forget('categories:tree'));
    }
}
