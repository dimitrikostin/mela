<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExecutorPayment extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    public const STATUSES = ['pending' => 'Ожидает оплаты', 'paid' => 'Оплачен', 'failed' => 'Отменён', 'partially_refunded' => 'Частично возвращён', 'refunded' => 'Возвращён'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'paid_at' => 'datetime'];
    }

    public function refunds(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ExecutorRefund::class);
    }

    /** Сколько ещё можно вернуть (в копейках). */
    public function refundable(): int
    {
        return in_array($this->status, ['paid', 'partially_refunded'], true)
            ? max(0, (int) $this->amount_kopecks - (int) $this->refunded_kopecks)
            : 0;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ExecutorProfile::class, 'executor_profile_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ExecutorService::class, 'executor_service_id');
    }
}
