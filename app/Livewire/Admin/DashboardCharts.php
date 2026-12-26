<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Services\AdminStats;
use Livewire\Component;

/** Четыре графика на главной админки. Диапазон общий для всех. */
class DashboardCharts extends Component
{
    use RequiresAdmin;

    public string $range = 'day';

    public function setRange(string $r): void
    {
        $this->range = array_key_exists($r, AdminStats::RANGES) ? $r : 'day';
    }

    public function render(AdminStats $stats)
    {
        $this->range = array_key_exists($this->range, AdminStats::RANGES) ? $this->range : 'day';

        return view('livewire.admin.dashboard-charts', [
            'ranges' => AdminStats::RANGES,
            'visitors' => $stats->visitors($this->range),
            'listings' => $stats->listings($this->range),
            'online' => $stats->online($this->range),
            'problems' => $stats->problems($this->range),
        ]);
    }
}
