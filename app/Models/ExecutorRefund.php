<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExecutorRefund extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['revoked' => 'boolean'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(ExecutorPayment::class, 'executor_payment_id');
    }
}
