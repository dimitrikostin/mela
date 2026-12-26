<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Проверяет возможности пользователя: ->middleware('role:customer'), 'role:executor', 'role:company', 'role:admin'.
 * Один аккаунт может сочетать возможности: заказчик (любой пользователь с российской почтой), исполнитель (есть профиль), компания.
 * Если возможности нет, GET-запрос отправляется туда, где её можно получить, или в раздел пользователя.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if ($user && collect($roles)->contains(fn ($role) => $this->has($user, $role))) {
            return $next($request);
        }

        if ($user && $request->isMethod('GET') && ! $request->expectsJson()) {
            return redirect($user->homeUrl())->with('error', 'Этот раздел вам недоступен. Объявления и сообщения доступны с почтой на российском домене.');
        }

        abort(403);
    }

    private function has($user, string $role): bool
    {
        return match ($role) {
            'admin' => $user->isAdmin(),
            'customer' => $user->isCustomer(),
            'executor' => $user->isExecutor(),
            'company' => $user->isCompany(),
            default => false,
        };
    }
}
