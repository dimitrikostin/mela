<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BoostOption extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    public $timestamps = false;
    protected $guarded = [];
}
