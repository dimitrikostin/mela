<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Services\AdminStats;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Сводка')]
class Summary extends Component
{
    use RequiresAdmin;

    public function render(AdminStats $stats)
    {
        return view('livewire.admin.summary', ['groups' => $stats->summary()]);
    }
}
