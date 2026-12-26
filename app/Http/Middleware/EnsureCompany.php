<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureCompany
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // Админ, исполнитель или заказчик открыл адрес кабинета компании: отправляем в его раздел вместо 403
        if ($user && ! ($user->company && ! $user->isAdmin()) && $request->isMethod('GET') && ! $request->expectsJson()) {
            return redirect($user->homeUrl());
        }

        abort_unless($user && ! $user->isAdmin() && $user->company, 403);

        // Бесплатная публикация месяца начисляется при первом входе в кабинет, даже если планировщик на сервере не запущен
        try {
            app(\App\Services\CreditService::class)->refillMonthlyFree($user->company);
        } catch (\Throwable $e) {
            report($e);
        }

        return $next($request);
    }
}
