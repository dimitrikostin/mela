<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErrorReport extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    public const STATUSES = ['new' => 'Новая', 'seen' => 'Просмотрена', 'resolved' => 'Исправлена'];

    protected function casts(): array
    {
        return ['user_comments' => 'array', 'first_seen_at' => 'datetime', 'last_seen_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shortClass(): string
    {
        return class_basename($this->exception);
    }
}
