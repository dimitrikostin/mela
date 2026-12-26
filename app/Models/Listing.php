<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/** Объявление мела.рф. */
class Listing extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    use SoftDeletes;

    protected $guarded = [];

    public const STATUSES = ['draft' => 'Черновик', 'pending' => 'На проверке', 'published' => 'Опубликовано', 'rejected' => 'Отклонено', 'archived' => 'Снято'];

    protected function casts(): array
    {
        return [
            'delivery' => 'boolean',
            'is_free' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Listing $l) {
            if (! $l->number) {
                $l->number = max(100000, (int) DB::table('listings')->max('number')) + random_int(1, 9);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(GeoCity::class, 'geo_city_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ListingPhoto::class)->orderBy('sort');
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('status', 'published')->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Сколько бесплатных объявлений пользователь уже разместил в этом месяце. */
    public static function freeUsedThisMonth(string $userId): int
    {
        return static::withTrashed()->where('user_id', $userId)->where('is_free', true)
            ->where('published_at', '>=', now()->startOfMonth())->count();
    }

    public function url(): string
    {
        return route('listing.show', $this->number);
    }

    public function priceText(): string
    {
        return $this->price === null ? 'Цена договорная' : ($this->price === 0 ? 'Даром' : self::money($this->price));
    }

    public function oldPriceText(): ?string
    {
        return $this->old_price && $this->price !== null && $this->old_price > $this->price ? self::money($this->old_price) : null;
    }

    public function conditionLabel(): ?string
    {
        return $this->condition ? (config('mela.conditions.'.$this->condition) ?? null) : null;
    }

    public function isNew(): bool
    {
        return $this->published_at && $this->published_at->gt(now()->subDays(2));
    }

    public function isBusiness(): bool
    {
        return $this->company_id !== null;
    }

    public function sellerName(): string
    {
        return $this->company?->name ?: ($this->user?->name ?: 'Продавец');
    }

    /** Параметры для карточки: [значение, подпись]. */
    public function cardSpecs(): array
    {
        return array_values(array_filter([
            $this->category ? [$this->category->name, 'категория'] : null,
            $this->conditionLabel() ? [$this->conditionLabel(), 'состояние'] : null,
            $this->delivery ? ['есть', 'доставка'] : null,
            $this->published_at ? [$this->published_at->translatedFormat('j M'), 'размещено'] : null,
        ]));
    }

    public static function money(int|float|null $v): string
    {
        return number_format((float) $v, 0, ',', ' ').' ₽';
    }
}
