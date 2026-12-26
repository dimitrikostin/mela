<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromoCode extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function valueLabel(): string
    {
        return $this->discount_type === 'percent'
            ? $this->discount_value.'%'
            : \App\Support\Money::format($this->discount_value);
    }

    public function scopeLabel(): string
    {
        return ['plan' => 'Тарифы вакансий', 'executor' => 'Тарифы исполнителей', 'all' => 'Все тарифы'][$this->scope] ?? $this->scope;
    }

    public function stateLabel(): string
    {
        if (! $this->is_active) {
            return 'Выключен';
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'Срок вышел';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'Ещё не начался';
        }
        if ($this->mode === 'personal' && $this->used_count > 0) {
            return 'Использован';
        }
        if ($this->max_uses && $this->used_count >= $this->max_uses) {
            return 'Лимит исчерпан';
        }

        return 'Действует';
    }
}
