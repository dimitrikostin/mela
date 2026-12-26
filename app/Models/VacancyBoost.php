<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VacancyBoost extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'stopped_at' => 'datetime',
            'allocations' => 'array',
        ];
    }
}
