<?php

namespace App\Http\Middleware;

use App\Support\SiteSettings;
use Closure;
use Illuminate\Http\Request;

/**
 * Ворота админки. Глобальный middleware: срабатывает раньше сессии и проверки входа (auth),
 * поэтому посторонний не видит даже страницу входа в админку.
 *
 * Домен админки задан (Админка → Вход в админку, ADMIN_HOST):
 *  - основной сайт: /admin и всё после него — на главную (разрешённый IP — на тот же адрес домена админки);
 *  - домен админки: только разрешённые IP (если список задан), только вход и админка; остальное — на основной сайт.
 * Домен не задан: /admin только с разрешённых IP (если список задан).
 */
class AdminGate
{
    /** Что открывается на домене админки. */
    public const ADMIN_HOST_PATHS = ['/', 'admin', 'admin/*', 'login', 'logout', 'two-factor', 'two-factor/*', 'livewire/*', 'forgot-password', 'reset-password/*', 'email/*', 'nav/badges', 'up', 'error-report'];

    public function handle(Request $request, Closure $next)
    {
        $host = SiteSettings::adminHost();
        $ipOk = SiteSettings::adminIpAllowed((string) $request->ip());
        $isAdminPath = $request->is('admin', 'admin/*');

        if ($host === '') {
            return $isAdminPath && ! $ipOk ? $this->toMain($request) : $next($request);
        }

        if (! SiteSettings::onAdminHost($request)) {
            if (! $isAdminPath) {
                return $next($request);
            }
            if ($ipOk && $request->isMethod('GET')) {
                return redirect()->away($request->getScheme().'://'.$host.$request->getRequestUri());
            }

            return $this->toMain($request);
        }

        // Домен админки: чужой IP или посторонний адрес — на основной сайт
        // Рекламная ссылка с ?pid=, по ошибке выданная с домена админки: переход на основной сайт с тем же pid (учёт сработает там)
        if ($request->query('pid') && $request->isMethod('GET') && ! $isAdminPath) {
            return redirect()->away(rtrim((string) config('app.url'), '/').$request->getRequestUri());
        }

        // Обычный адрес сайта на домене админки (например, ссылка из уведомления): тот же адрес на основном сайте
        if (! $request->is(...self::ADMIN_HOST_PATHS) && ! $isAdminPath && $request->isMethod('GET') && ! $request->expectsJson()) {
            return redirect()->away(rtrim((string) config('app.url'), '/').$request->getRequestUri());
        }

        if (! $ipOk || ! $request->is(...self::ADMIN_HOST_PATHS)) {
            return $this->toMain($request);
        }

        return $next($request);
    }

    private function toMain(Request $request)
    {
        if ($request->is('livewire/*') || $request->expectsJson()) {
            abort(404);
        }

        return redirect()->away(rtrim((string) config('app.url'), '/').'/');
    }
}
