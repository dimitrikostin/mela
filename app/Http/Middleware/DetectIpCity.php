<?php

namespace App\Http\Middleware;

use App\Services\IpCityService;
use App\Support\Geo;
use App\Support\TestMode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Определяет город по IP при первом открытии страницы сайта в браузере (один запрос к стороннему сервису на IP).
 * Не работает для консоли, AJAX/Livewire, API-подобных запросов, ботов, администраторов, страниц входа и регистрации.
 */
class DetectIpCity
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            if ($this->applicable($request)) {
                // Одна попытка на сессию, даже если сервис не ответил
                $request->session()->put('ipcity_tried', true);
                app(IpCityService::class)->ensure((string) $request->ip());
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $next($request);
    }

    private function applicable(Request $request): bool
    {
        if (app()->runningInConsole() || ! IpCityService::enabled() || TestMode::on()) {
            return false;
        }

        if (! $request->isMethod('GET') || $request->ajax() || $request->expectsJson() || $request->header('X-Livewire')) {
            return false;
        }

        if (! str_contains((string) $request->header('Accept'), 'text/html')) {
            return false;
        }

        if ($request->is('login', 'register', 'register/*', 'forgot-password', 'reset-password/*', 'two-factor*', 'admin', 'admin/*',
            'livewire*', 'up', 'payments/*', '_lt/*', 'mailing/*', 'docs/*', 'storage/*', 'email/*', 'logout')) {
            return false;
        }

        // Боты, скрипты и подозрительные клиенты не тратят запросы к сервису определения города
        if (\App\Support\UserAgent::classify($request)['kind'] !== 'human') {
            return false;
        }

        if ($request->hasSession() === false || $request->session()->has('ipcity_tried')) {
            return false;
        }

        // Запрос идёт для каждого нового IP, даже если город уже выбран: так адрес попадает в базу и статистику
        return IpCityService::queryable($request->ip());
    }
}
