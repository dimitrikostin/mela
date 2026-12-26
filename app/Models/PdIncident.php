<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PdIncident extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;

    protected $table = 'pd_incidents';
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'answered_at' => 'datetime',
            'deadline_at' => 'date',
            'detected_at' => 'datetime',
            'rkn_notified_at' => 'datetime',
            'rkn_result_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'period_from' => 'date',
            'period_to' => 'date',
        ];
    }
}
