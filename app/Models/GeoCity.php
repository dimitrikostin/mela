<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeoCity extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_center' => 'boolean', 'auto_added_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Адрес страницы «Работа в городе» задаётся один раз и потом не меняется (ссылки уже в поиске)
        static::creating(function (GeoCity $c) {
            if (! $c->slug) {
                $c->slug = static::uniqueSlug((string) $c->name, $c->geo_region_id);
            }
        });
    }

    public static function uniqueSlug(string $name, $regionId = null): string
    {
        $slug = \App\Support\CityName::slug($name);
        if (! static::where('slug', $slug)->exists()) {
            return $slug;
        }

        $region = $regionId ? GeoRegion::whereKey($regionId)->value('name') : null;
        $base = $region ? $slug.'-'.\App\Support\CityName::slug(explode(' ', $region)[0]) : $slug;
        $try = $base;
        for ($n = 2; static::where('slug', $try)->exists(); $n++) {
            $try = $base.'-'.$n;
        }

        return $try;
    }

    /** «во Владимире»: ручная форма из админки или по правилам. */
    public function inName(): string
    {
        return trim((string) $this->name_in) ?: \App\Support\CityName::in((string) $this->name);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(GeoRegion::class, 'geo_region_id');
    }

    public function zone(): string
    {
        return (string) $this->region?->zone;
    }

    /** «Москва и Московская область», «Тульская область» — как называется зона, в которой видны объявления. */
    public function zoneLabel(): string
    {
        $names = GeoRegion::where('zone', $this->zone())->orderBy('id')->pluck('name');

        if ($names->count() > 1) {
            return $names->map(fn ($n) => $n)->implode(' и ');
        }

        return (string) $names->first();
    }
}
