<?php

namespace App\Http\Middleware;

use App\Services\TwoFactorService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Пока вход не подтверждён кодом из письма (или доверенным браузером), доступны только страница кода и выход. */
class EnsureTwoFactor
{
    public function __construct(private TwoFactorService $tf)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $this->tf->enabled() || $this->tf->passed($request, $user)) {
            return $next($request);
        }

        if ($request->is('two-factor', 'two-factor/*', 'logout', 'up')) {
            return $next($request);
        }

        if ($this->tf->trustedByCookie($request, $user)) {
            $this->tf->markPassed($user);

            return $next($request);
        }

        if ($request->isMethod('GET') && ! $request->expectsJson() && ! $request->is('livewire*', 'nav/badges')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        if ($request->expectsJson() || $request->is('livewire*', 'nav/badges')) {
            abort(401, 'Подтвердите вход кодом из письма.');
        }

        return redirect()->route('two-factor');
    }
}
