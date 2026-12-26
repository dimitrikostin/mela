<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceRequest extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    /** Где нужна услуга, для карточки: город заявки, а если удалённо или город не указан — «Онлайн». */
    public function placeLabel(): ?string
    {
        return ! $this->is_remote && $this->city ? $this->city : 'Онлайн';
    }

    protected static function booted(): void
    {
        static::creating(fn (ServiceRequest $r) => $r->ref ??= \App\Support\RefCode::make()); // ref-номер для владельца и поддержки
    }

    protected $guarded = [];

    public const STATUSES = [
        'draft' => 'Черновик',
        'pending' => 'На проверке',
        'open' => 'Принимает отклики',
        'in_progress' => 'Исполнитель выбран',
        'closed' => 'Выполнена',
        'cancelled' => 'Отменена',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'is_remote' => 'boolean', 'is_blocked' => 'boolean'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ServiceRequestPhoto::class)->orderBy('sort')->orderBy('id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(RequestResponse::class)->latest('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class);
    }

    /** Заявка на доске: принимает отклики, не заблокирована и не просрочена. */
    public function scopeOnBoard(Builder $q): Builder
    {
        return $q->where('status', 'open')->where('is_blocked', false)->where('expires_at', '>', now());
    }

    public function isOnBoard(): bool
    {
        return $this->status === 'open' && ! $this->is_blocked && $this->expires_at?->isFuture();
    }

    public function stateLabel(): array
    {
        if ($this->is_blocked) {
            return ['Заблокирована', 'badge-danger'];
        }
        if ($this->status === 'draft') {
            return $this->moderation_note ? ['Нужно исправить', 'badge-danger'] : ['Черновик', 'badge-warn'];
        }
        if ($this->status === 'pending') {
            return ['На проверке', 'badge-warn'];
        }
        if ($this->status === 'open') {
            return $this->expires_at?->isFuture() ? ['Принимает отклики', 'badge-ok'] : ['Срок истёк', 'badge-warn'];
        }

        return [self::STATUSES[$this->status] ?? $this->status, $this->status === 'cancelled' ? 'badge-danger' : 'badge-ok'];
    }

    public function budgetLabel(): string
    {
        return $this->budget_kopecks ? 'до '.Money::format($this->budget_kopecks) : 'Бюджет не указан';
    }

    /** Имя заказчика на доске: только имя без фамилии. */
    public function publicName(): string
    {
        return trim(explode(' ', (string) $this->customer?->name)[0]) ?: 'Заказчик';
    }
}
