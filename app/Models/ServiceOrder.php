<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceOrder extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    public const STATUSES = [
        'proposed' => ['Ждёт ответа исполнителя', 'badge-warn'],
        'in_progress' => ['В работе', 'badge-ok'],
        'review' => ['Ждёт подтверждения заказчика', 'badge-warn'],
        'done' => ['Выполнен', 'badge-ok'],
        'declined' => ['Исполнитель отказался', 'badge-danger'],
        'cancelled' => ['Отменён', 'badge-danger'],
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime', 'executor_done_at' => 'datetime', 'completed_at' => 'datetime',
            'closed_at' => 'datetime', 'confirm_due_at' => 'datetime', 'auto_confirmed' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id')->withTrashed()->withDefault(User::placeholder());
    }

    public function executorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executor_user_id')->withTrashed()->withDefault(User::placeholder());
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ExecutorProfile::class, "executor_profile_id")->withTrashed();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ExecutorService::class, 'executor_service_id');
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(ExecutorReview::class);
    }

    public function stateLabel(): array
    {
        return self::STATUSES[$this->status] ?? [$this->status, 'badge-warn'];
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['proposed', 'in_progress', 'review'], true);
    }

    public function priceLabel(): string
    {
        return $this->price_kopecks ? Money::format($this->price_kopecks) : 'Цена не указана';
    }
}
