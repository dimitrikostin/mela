<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\WithCustomPagination;
use App\Models\Listing;
use App\Models\User;
use Livewire\Component;

/** Публичный профиль продавца (как на Kufar / leboncoin) */
class Show extends Component
{
    use WithCustomPagination;

    public User $user;

    public function mount(User $user): void
    {
        $this->user = $user;
    }

    public function render()
    {
        return view('livewire.users.show', [
            'listings' => Listing::active()->forCards()
                ->where('user_id', $this->user->id)
                ->ranked()->paginate(24),
        ])->title($this->user->name.' — объявления продавца');
    }
}
