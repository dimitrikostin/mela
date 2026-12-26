<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExecutorReview extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['replied_at' => 'datetime', 'disputed_at' => 'datetime', 'is_hidden' => 'boolean'];
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_hidden', false);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ExecutorProfile::class, 'executor_profile_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id')->withTrashed()->withDefault(User::placeholder());
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ExecutorService::class, 'executor_service_id');
    }

    public function stars(): string
    {
        return str_repeat('★', $this->rating).str_repeat('☆', 5 - $this->rating);
    }

    public function authorName(): string
    {
        if (! $this->customer->exists || $this->customer->trashed()) {
            return User::DELETED_NAME;
        }

        return trim(explode(' ', (string) $this->customer->name)[0]) ?: 'Заказчик';
    }
}
