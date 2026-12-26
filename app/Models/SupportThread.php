<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SupportThread extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public const KINDS = ['company' => 'Компании', 'executor' => 'Исполнители', 'customer' => 'Заказчики'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Имя собеседника для админа: компания или пользователь. */
    public function title(): string
    {
        return $this->company?->name ?? $this->user?->name ?? 'Без имени';
    }

    public function subtitle(): string
    {
        return $this->company ? 'ИНН '.$this->company->inn : (string) $this->user?->email;
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(SupportMessage::class)->latestOfMany();
    }
}
