<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyNotification extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    /** Ссылка всегда на основной сайт, даже если уведомление создано на домене админки (и для старых записей) */
    protected function url(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn (?string $v) => \App\Support\PublicUrl::fix($v),
            set: fn (?string $v) => \App\Support\PublicUrl::fix($v),
        );
    }

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
