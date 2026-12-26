<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/** Раздел (parent_id = null) или подкатегория объявлений. */
class Category extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->where('is_active', true)->orderBy('sort');
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    /** Разделы с подкатегориями (кеш 10 минут, сбрасывается при сохранении). */
    public static function tree(): Collection
    {
        return Cache::remember('mela.categories', 600, fn () => static::whereNull('parent_id')->where('is_active', true)
            ->orderBy('sort')->with('children')->get());
    }

    /** id самой категории и всех её подкатегорий — для выборки объявлений раздела. */
    public function selfAndChildIds(): array
    {
        return $this->isRoot() ? [$this->id, ...$this->children->pluck('id')->all()] : [$this->id];
    }

    public function url(): string
    {
        return $this->isRoot() ? route('catalog', $this->slug) : route('catalog', [$this->parent?->slug, $this->slug]);
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('mela.categories'));
        static::deleted(fn () => Cache::forget('mela.categories'));
    }
}
