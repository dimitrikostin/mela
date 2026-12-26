<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Базовые заголовки безопасности для всех страниц (если их уже не выставил nginx). */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $h = $response->headers;

        // Сайт нельзя встроить во фрейм на чужом сайте (защита от кликджекинга)
        if (! $h->has('X-Frame-Options')) {
            $h->set('X-Frame-Options', 'SAMEORIGIN');
        }
        $h->set('X-Content-Type-Options', 'nosniff');
        if (! $h->has('Referrer-Policy')) {
            $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        if (! $h->has('Permissions-Policy')) {
            $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(self "https://auth.robokassa.ru")');
        }
        if ($request->isSecure() && app()->isProduction() && ! $h->has('Strict-Transport-Security')) {
            $h->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Просим браузер присылать модель устройства: по ней определяется только марка (Apple, Samsung…) для статистики, модель не сохраняется
        if (! $h->has('Accept-CH') && str_contains((string) $h->get('Content-Type'), 'text/html')) {
            $h->set('Accept-CH', 'Sec-CH-UA-Model, Sec-CH-UA-Platform');
        }

        return $response;
    }
}
