<?php

namespace App\Livewire\Admin;

use App\Models\Company;
use App\Models\ExecutorProfile;
use App\Models\SiteVisit;
use App\Models\User;
use Livewire\Component;

/** Сколько пользователей зарегистрировано и кто сейчас на сайте (обновляется раз в полминуты). */
class OnlineNow extends Component
{
    use \App\Livewire\Concerns\RequiresAdmin;

    public const WINDOW_MIN = 5;

    public function render()
    {
        $since = now()->subMinutes(self::WINDOW_MIN);
        $online = SiteVisit::people()->where('last_seen_at', '>=', $since);
        $total = (clone $online)->distinct()->count('visitor_id');
        $auth = (clone $online)->whereNotNull('user_id')->distinct()->count('visitor_id');

        $users = User::where('role', '!=', 'admin');

        return view('livewire.admin.online-now', [
            'minutes' => self::WINDOW_MIN,
            'online' => $total,
            'onlineAuth' => $auth,
            'onlineGuests' => max(0, $total - $auth),
            'users' => (clone $users)->count(),
            'usersWeek' => (clone $users)->where('created_at', '>=', now()->subDays(7))->count(),
            'companies' => Company::count(),
            'executors' => ExecutorProfile::count(),
        ]);
    }
}
