<?php

use App\Http\Middleware\DetectCity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Тема выставляется из JS, поэтому её cookie не шифруем
        $middleware->encryptCookies(except: ['theme']);

        // Robokassa шлёт ResultURL без CSRF-токена
        $middleware->validateCsrfTokens(except: ['payments/robokassa/*']);

        // Определение города по IP (DaData) для всех web-запросов
        $middleware->web(append: [DetectCity::class]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
