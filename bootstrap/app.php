<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'company' => \App\Http\Middleware\EnsureCompany::class,
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);

        // Ворота админки: домен и IP проверяются раньше сессии и входа (иначе посторонний видел бы страницу входа)
        $middleware->prepend(\App\Http\Middleware\AdminGate::class);
        $middleware->prepend(\App\Http\Middleware\SeoFiles::class); // robots.txt и sitemap.xml — раньше ворот админки

        // Cookie с оформлением ставит и читает JavaScript, поэтому она не шифруется
        $middleware->encryptCookies(except: ['slj_theme', 'slj_welcome']);

        // Форма «Отправить разработчикам» работает и когда сессия недоступна из-за самой ошибки; защита: случайный токен и ограничение частоты
        $middleware->validateCsrfTokens(except: ['error-report', '_lt/*', 'payments/robokassa/*']);

        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class, \App\Http\Middleware\AdminHost::class, \App\Http\Middleware\TestModeAccess::class, \App\Http\Middleware\MaintenanceMode::class, \App\Http\Middleware\GeoRedirect::class, \App\Http\Middleware\DetectIpCity::class, \App\Http\Middleware\AdLinkRedirect::class, \App\Http\Middleware\TrackVisit::class, \App\Http\Middleware\EnsureTwoFactor::class]);

        $middleware->redirectUsersTo(fn () => auth()->user()?->homeUrl() ?? route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Необработанные ошибки пишем в журнал админки (404, валидация, права и т.п. Laravel не передаёт)
        $exceptions->report(function (\Throwable $e) {
            \App\Services\ErrorLogger::record($e);
        });

        // Подделанный запрос Livewire (загрузка файла в компонент без загрузки файлов, например вход) — это сканеры уязвимостей,
        // а не ошибка сайта: отвечаем 400, в журнал ошибок не пишем, а в журнал доступа — «Подозрительный запрос»
        // (не чаще раза в минуту с одного IP, чтобы прогон сканера не завалил журнал)
        $exceptions->dontReport(\Livewire\Features\SupportFileUploads\MissingFileUploadsTraitException::class);
        $exceptions->render(function (\Livewire\Features\SupportFileUploads\MissingFileUploadsTraitException $e, \Illuminate\Http\Request $request) {
            if (\Illuminate\Support\Facades\Cache::add('probe:'.sha1((string) $request->ip()), 1, 60)) {
                preg_match('/on the \[([^\]]+)\] component/', $e->getMessage(), $m);
                \App\Models\AccessLog::record('security.probe', null, 'livewire', $m[1] ?? null, [
                    'reason' => 'Загрузка файла в компонент без загрузок',
                    'path' => '/'.ltrim($request->path(), '/'),
                    'referer' => \Illuminate\Support\Str::limit((string) $request->headers->get('referer'), 200, ''),
                ]);
            }

            return response('Bad Request', 400);
        });

        // Истекла сессия (419) у обычной формы: вместо страницы с ошибкой возвращаем на вход.
        // Запросы Livewire и JSON не трогаем, их обрабатывает сам Livewire.
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->hasHeader('X-Livewire') || $request->expectsJson()) {
                return null;
            }

            return redirect()->route('login')->with('status', 'Сессия истекла. Войдите снова.');
        });
    })->create();
