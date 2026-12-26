<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            $perm = \App\Support\AdminPermissions::forRoute($request->route()?->getName());

            if (! $user->canAdmin($perm)) {
                abort(403, 'У вас нет доступа к этому разделу админки.');
            }

            return $next($request);
        }

        // Вошедший пользователь (компания, исполнитель, заказчик) открыл адрес админки: отправляем в его раздел вместо 403
        if ($user && $request->isMethod('GET') && ! $request->expectsJson()) {
            return redirect($user->homeUrl());
        }

        abort(403);
    }
}
