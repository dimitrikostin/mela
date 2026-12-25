<?php

namespace App\Models;

use Database\Factories\ListingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Listing extends Model
{
    /** @use HasFactory<ListingFactory> */
    use HasFactory;

    /** Выражение tsvector — должно совпадать с индексом listings_search_idx */
    public const TSV = "setweight(to_tsvector('russian', coalesce(title, '')), 'A') || setweight(to_tsvector('russian', coalesce(description, '')), 'B')";

    /** Колонки для карточек в ленте (без description — ленте он не нужен) */
    public const CARD_COLUMNS = [
        'listings.id', 'listings.user_id', 'listings.category_id', 'listings.city_id', 'listings.title', 'listings.slug',
        'listings.price', 'listings.currency', 'listings.delivery', 'listings.status', 'listings.bumped_at',
        'listings.promoted_until', 'listings.vip_until', 'listings.created_at',
    ];

    protected $fillable = [
        'user_id', 'category_id', 'city_id', 'title', 'slug', 'description', 'price', 'currency',
        'condition', 'phone', 'delivery', 'status', 'bumped_at', 'promoted_until', 'vip_until',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'delivery' => 'boolean',
            'bumped_at' => 'datetime',
            'promoted_until' => 'datetime',
            'vip_until' => 'datetime',
        ];
    }

    // ---------- Связи ----------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)->orderBy('position')->orderBy('id');
    }

    /** Первое готовое фото — для карточек */
    public function cover(): HasOne
    {
        return $this->hasOne(ListingImage::class)->ofMany(
            ['position' => 'min', 'id' => 'min'],
            fn ($q) => $q->where('status', 'ready')
        );
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    // ---------- Скоупы ----------

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('listings.status', 'active');
    }

    /** Лёгкая выборка для ленты: нужные колонки + связи из кэша/одним запросом */
    public function scopeForCards(Builder $q): Builder
    {
        return $q->select(self::CARD_COLUMNS)->with(['cover', 'city:id,name,slug']);
    }

    public function scopeVip(Builder $q): Builder
    {
        return $q->where('vip_until', '>', now());
    }

    /** Сначала ТОП/VIP, затем по дате поднятия */
    public function scopeRanked(Builder $q): Builder
    {
        return $q->orderByRaw('CASE WHEN promoted_until > ? THEN 1 ELSE 0 END DESC', [now()])
            ->orderByDesc('bumped_at');
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }

        if (DB::getDriverName() === 'pgsql') {
            return $q->where(function (Builder $w) use ($term) {
                $w->whereRaw('('.self::TSV.") @@ websearch_to_tsquery('russian', ?)", [$term])
                    ->orWhere('title', 'ilike', '%'.addcslashes($term, '%_\\').'%');
            });
        }

        return $q->where('title', 'like', '%'.$term.'%');
    }

    // ---------- Хелперы ----------

    public function isTop(): bool
    {
        return $this->promoted_until?->isFuture() ?? false;
    }

    public function isVip(): bool
    {
        return $this->vip_until?->isFuture() ?? false;
    }

    public function url(): string
    {
        return route('listings.show', ['listing' => $this->id, 'slug' => $this->slug]);
    }

    public function priceLabel(): string
    {
        if ($this->price === null) {
            return 'Договорная';
        }
        if ((float) $this->price === 0.0) {
            return 'Даром';
        }

        $symbol = ['RUB' => '₽', 'EUR' => '€', 'USD' => '$'][$this->currency] ?? $this->currency;

        return number_format((float) $this->price, 0, ',', ' ').' '.$symbol;
    }

    /** Категория из кэша дерева (без запроса к БД на каждую карточку) */
    public function cachedCategory(): ?Category
    {
        foreach (Category::tree() as $root) {
            if ($root->id === $this->category_id) {
                return $root;
            }
            if ($c = $root->children->firstWhere('id', $this->category_id)) {
                return $c;
            }
        }

        return null;
    }

    protected static function booted(): void
    {
        static::deleting(fn (Listing $l) => $l->images->each->delete()); // удаляем и файлы из хранилища

        static::saving(function (Listing $l) {
            if ($l->isDirty('title') || ! $l->slug) {
                $l->slug = Str::limit(Str::slug($l->title), 120, '') ?: 'listing';
            }
        });
    }
}
