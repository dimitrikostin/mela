<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExecutorWorkSection extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    public function works(): HasMany
    {
        return $this->hasMany(ExecutorWork::class)->orderBy('sort')->orderByDesc('id');
    }
}
