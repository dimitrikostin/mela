<?php

namespace App\Models;

use App\Support\ListingFilters;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class SavedSearch extends Model
{
    protected $fillable = ['user_id', 'name', 'params', 'last_seen_at'];

    protected function casts(): array
    {
        return ['params' => 'array', 'last_seen_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function url(): string
    {
        return route('listings.index', $this->params);
    }

    /** Сколько новых объявлений с последнего просмотра (показываем до 99+, кэш 2 мин) */
    public function newCount(): int
    {
        return Cache::remember("saved:{$this->id}:{$this->last_seen_at?->timestamp}", 120, function () {
            $q = ListingFilters::apply(Listing::active(), $this->params, null)
                ->where('listings.created_at', '>', $this->last_seen_at);

            return min(99, $q->count('listings.id'));
        });
    }
}
