<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class City extends Model
{
    protected $fillable = ['name', 'slug', 'region', 'fias_id', 'kladr_id', 'lat', 'lng', 'is_popular', 'sort'];

    protected function casts(): array
    {
        return ['is_popular' => 'boolean'];
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public static function popular()
    {
        return Cache::remember('cities:popular', now()->addHour(), fn () => static::query()
            ->where('is_popular', true)->orderBy('sort')->orderBy('name')->get());
    }

    public static function uniqueSlug(string $name, ?string $region = null): string
    {
        $base = Str::slug($name) ?: 'city';
        $slug = $base;
        if (static::where('slug', $slug)->exists() && $region) {
            $slug = $base.'-'.Str::slug($region);
        }
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('cities:popular'));
    }
}
