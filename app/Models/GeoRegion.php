<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GeoRegion extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    public $timestamps = false;

    protected $guarded = [];

    public function cities(): HasMany
    {
        return $this->hasMany(GeoCity::class)->orderBy('sort');
    }
}
