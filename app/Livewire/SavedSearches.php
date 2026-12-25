<?php

namespace App\Livewire;

use App\Models\SavedSearch;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Сохранённые поиски')]
class SavedSearches extends Component
{
    public function open(int $id)
    {
        $search = SavedSearch::where('user_id', Auth::id())->findOrFail($id);
        $search->update(['last_seen_at' => now()]);

        return $this->redirect($search->url());
    }

    public function delete(int $id): void
    {
        SavedSearch::where('user_id', Auth::id())->whereKey($id)->delete();
    }

    public function render()
    {
        return view('livewire.saved-searches', [
            'searches' => SavedSearch::where('user_id', Auth::id())->latest()->get(),
        ]);
    }
}
