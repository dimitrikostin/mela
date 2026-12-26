<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PublicationCredit extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
