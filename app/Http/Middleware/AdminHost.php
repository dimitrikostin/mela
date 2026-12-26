<?php

namespace App\Http\Middleware;

use App\Support\SiteSettings;
use Closure;
use Illuminate\Http\Request;

/**
 * Домен админки, часть, которой нужна сессия (проверки домена и IP — в AdminGate, он срабатывает раньше):
 *  - корень домена админки ведёт во вход или в админку;
 *  - вошедший не-администратор на домене админки разлогинивается и уходит на основной сайт.
 */
class AdminHost
{
    public function handle(Request $request, Closure $next)
    {
        if (! SiteSettings::onAdminHost($request)) {
            return $next($request);
        }

        $user = $request->user();

        if ($request->path() === '/') {
            return redirect($user?->isAdmin() ? '/admin' : '/login');
        }

        if ($user && ! $user->isAdmin() && ! $request->is('logout', 'livewire/*')) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Ведём туда же, куда шёл пользователь, но на основном сайте (например, по ссылке из старого уведомления)
            return redirect()->away(rtrim((string) config('app.url'), '/').'/'.ltrim($request->getRequestUri(), '/'));
        }

        return $next($request);
    }
}
