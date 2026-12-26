<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ExecutorWorkPhoto extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    public const STATUSES = ['pending' => 'на проверке', 'approved' => 'опубликовано', 'rejected' => 'отклонено'];

    public function work(): BelongsTo
    {
        return $this->belongsTo(ExecutorWork::class, 'executor_work_id');
    }

    public function url(): string
    {
        return Storage::disk(config('slonj.media.disk'))->url($this->image_path);
    }

    public function thumbUrl(): string
    {
        return Storage::disk(config('slonj.media.disk'))->url($this->thumb_path);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->moderation_status] ?? $this->moderation_status;
    }

    public function badgeClass(): string
    {
        return ['approved' => 'badge-ok', 'rejected' => 'badge-danger'][$this->moderation_status] ?? 'badge-warn';
    }
}
