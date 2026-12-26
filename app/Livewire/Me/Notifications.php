<?php

namespace App\Livewire\Me;

use App\Models\UserNotification;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Уведомления: события по заказам, отзывам и проверкам. Открытие страницы отмечает их прочитанными. */
#[Layout('components.layouts.app')]
#[Title('Уведомления')]
class Notifications extends Component
{
    public function render()
    {
        $items = UserNotification::where('user_id', auth()->id())->latest('id')->limit(100)->get();
        $unreadIds = $items->whereNull('read_at')->pluck('id');

        if ($unreadIds->isNotEmpty()) {
            UserNotification::whereIn('id', $unreadIds)->update(['read_at' => now()]);
        }

        return view('livewire.me.notifications', ['items' => $items, 'unreadIds' => $unreadIds->all()]);
    }
}
