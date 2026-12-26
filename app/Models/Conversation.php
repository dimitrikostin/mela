<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'contacts_shown_at' => 'datetime',
            'last_message_at' => 'datetime',
            'executor_locked_at' => 'datetime',
            'customer_suspended_at' => 'datetime',
            'executor_suspended_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id')->withTrashed()->withDefault(User::placeholder());
    }

    public function executorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executor_user_id')->withTrashed()->withDefault(User::placeholder());
    }

    public function executorProfile(): BelongsTo
    {
        return $this->belongsTo(ExecutorProfile::class)->withTrashed()
            ->withDefault(fn (ExecutorProfile $p) => $p->forceFill(['display_name' => User::DELETED_NAME, 'status' => 'blocked', 'phone' => null]));
    }

    /** Кто-то из участников удалил аккаунт: переписка остаётся для чтения. */
    public function partyGone(): bool
    {
        return ! $this->customer->exists || $this->customer->trashed() || ! $this->executorUser->exists || $this->executorUser->trashed();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ExecutorService::class, 'executor_service_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class);
    }

    /** Сторона пользователя в беседе: customer, executor или null, если он не участник. */
    public function sideOf(?User $user): ?string
    {
        if (! $user) {
            return null;
        }
        if ($user->id === $this->customer_id) {
            return 'customer';
        }

        return $user->id === $this->executor_user_id ? 'executor' : null;
    }

    public static function otherSide(string $side): string
    {
        return $side === 'customer' ? 'executor' : 'customer';
    }

    /** Беседы, видимые пользователю в его списке. */
    public static function visibleTo(User $user)
    {
        return static::where(fn ($q) => $q
            ->where(fn ($w) => $w->where('customer_id', $user->id)->where('customer_status', 'active'))
            ->orWhere(fn ($w) => $w->where('executor_user_id', $user->id)->where('executor_status', 'active')));
    }
}
