<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VacancyEvent extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
