<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundRequest extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    public const STATUSES = ['pending' => 'На рассмотрении', 'approved' => 'Одобрена', 'rejected' => 'Отклонена'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime', 'offer_calc' => 'array'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
