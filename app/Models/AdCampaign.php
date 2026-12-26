<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Рекламная кампания: группа рекламных ссылок для фильтра и отчёта. */
class AdCampaign extends Model
{
    use HasUlids;

    protected $guarded = [];

    public function links(): HasMany
    {
        return $this->hasMany(AdLink::class, 'campaign_id');
    }
}
