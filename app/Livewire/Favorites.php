<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithCustomPagination;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Избранное')]
class Favorites extends Component
{
    use WithCustomPagination;

    public function render()
    {
        return view('livewire.favorites', [
            'listings' => Auth::user()->favorites()
                ->select(\App\Models\Listing::CARD_COLUMNS)->with(['cover', 'city:id,name,slug'])
                ->orderByPivot('created_at', 'desc')
                ->paginate(24),
        ]);
    }
}
