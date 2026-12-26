<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    public const REASONS = [
        'fraud' => 'Мошенничество или просьба об оплате вне сервиса',
        'spam' => 'Спам или навязчивая реклама',
        'abuse' => 'Оскорбления или угрозы',
        'links' => 'Опасные ссылки или попытка обойти запрет на ссылки',
        'other' => 'Другое',
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function against(): BelongsTo
    {
        return $this->belongsTo(User::class, 'against_user_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
