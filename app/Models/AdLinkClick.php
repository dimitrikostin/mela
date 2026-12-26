<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdLinkClick extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['clicked_at' => 'datetime', 'is_unique' => 'boolean'];
    }
}
