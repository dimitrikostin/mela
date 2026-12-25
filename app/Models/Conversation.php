<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;

class Conversation extends Model
{
    protected $fillable = ['listing_id', 'buyer_id', 'seller_id', 'last_message_at'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function lastMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function scopeForUser(Builder $q, int $userId): Builder
    {
        return $q->where(fn ($w) => $w->where('buyer_id', $userId)->orWhere('seller_id', $userId));
    }

    public function hasParticipant(int $userId): bool
    {
        return $this->buyer_id === $userId || $this->seller_id === $userId;
    }

    public function otherUserId(int $me): int
    {
        return $this->buyer_id === $me ? $this->seller_id : $this->buyer_id;
    }

    /** Непрочитанные сообщения пользователя (для бейджа в шапке), кэш 20 сек */
    public static function unreadCount(int $userId): int
    {
        return Cache::remember("unread:{$userId}", 20, fn () => Message::query()
            ->whereNull('read_at')
            ->where('user_id', '!=', $userId)
            ->whereIn('conversation_id', static::forUser($userId)->select('id'))
            ->count());
    }
}
