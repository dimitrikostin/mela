<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Попытка оплаты через Robokassa. id — InvId. */
class GatewayPayment extends Model
{
    protected $guarded = [];

    public const STATUSES = ['pending' => 'Ожидает оплаты', 'paid' => 'Оплачен', 'failed' => 'Отклонён', 'expired' => 'Не оплачен (истёк)', 'duplicate' => 'Повторная оплата'];

    protected function casts(): array
    {
        return ['is_test' => 'boolean', 'receipt' => 'array', 'meta' => 'array', 'paid_at' => 'datetime', 'checked_at' => 'datetime'];
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(GatewayRefund::class);
    }

    public function payable(): Payment|ExecutorPayment|null
    {
        return $this->payable_type === 'executor_payment'
            ? ExecutorPayment::find($this->payable_id)
            : Payment::find($this->payable_id);
    }

    public static function typeOf(Payment|ExecutorPayment $p): string
    {
        return $p instanceof ExecutorPayment ? 'executor_payment' : 'payment';
    }

    /** Оплаченная попытка для платежа сайта (по ней делаются возвраты). */
    public static function paidFor(Payment|ExecutorPayment $p): ?self
    {
        return self::where('payable_type', self::typeOf($p))->where('payable_id', $p->id)
            ->where('status', 'paid')->latest('id')->first();
    }
}
