<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    public const PURPOSES = ['plan' => 'Пакет публикаций', 'subscription' => 'Подписка', 'boost' => 'Дни приоритета', 'executor' => 'Услуги исполнителей'];
    public const STATUSES = ['pending' => 'Ожидает оплаты', 'paid' => 'Оплачен', 'failed' => 'Отменён', 'partially_refunded' => 'Частично возвращён', 'refunded' => 'Возвращён'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'paid_at' => 'datetime', 'dispute_cleared_at' => 'datetime'];
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** Сколько ещё можно вернуть (в копейках). */
    public function refundable(): int
    {
        return in_array($this->status, ['paid', 'partially_refunded'], true)
            ? max(0, $this->amount_kopecks - $this->refunded_kopecks)
            : 0;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
