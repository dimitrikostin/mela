<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriorityCredit extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function remaining(): int
    {
        return max(0, $this->total_days - $this->used_days);
    }
}
