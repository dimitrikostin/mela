<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteVisit extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'last_seen_at' => 'datetime', 'is_new' => 'boolean'];
    }

    /** Визиты людей: браузер подтвердил визит скриптом (null — визиты до появления проверки, тоже считаем). */
    public function scopePeople($q)
    {
        return $q->where(fn ($w) => $w->where('js_ok', true)->orWhereNull('js_ok'));
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
