<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExecutorWork extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_hidden' => 'boolean', 'has_pending_text' => 'boolean'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ExecutorProfile::class, 'executor_profile_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ExecutorWorkSection::class, 'executor_work_section_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ExecutorService::class, 'executor_service_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ExecutorWorkPhoto::class)->orderBy('sort')->orderBy('id');
    }

    public function approvedPhotos(): HasMany
    {
        return $this->hasMany(ExecutorWorkPhoto::class)->where('moderation_status', 'approved')->orderBy('sort')->orderBy('id');
    }

    /** Работа показывается посетителям: текст одобрен, не скрыта, есть хотя бы одно одобренное фото. */
    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_hidden', false)->where('moderation_status', 'approved')
            ->whereHas('photos', fn ($p) => $p->where('moderation_status', 'approved'));
    }

    /** Что-то ждёт проверки администратором: новая работа, правка текста или новые фото. */
    public function scopeNeedsReview(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->where('moderation_status', 'pending')->orWhere('has_pending_text', true)
            ->orWhereHas('photos', fn ($p) => $p->where('moderation_status', 'pending')));
    }

    public function statusLabel(): string
    {
        return ['pending' => 'на проверке', 'approved' => 'опубликована', 'rejected' => 'отклонена'][$this->moderation_status] ?? $this->moderation_status;
    }
}
