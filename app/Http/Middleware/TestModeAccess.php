<?php

namespace App\Http\Middleware;

use App\Support\TestMode;
use Closure;
use Illuminate\Http\Request;

/** Тестовый режим: доступ только с разрешённых IP (если включено), тестовая оплата вместо Robokassa и оплата только для списка e-mail. */
class TestModeAccess
{
    public function handle(Request $request, Closure $next)
    {
        // Режим dev-платежей: оплата только для пользователей из списка, у остальных онлайн-оплата выключена
        if (\App\Support\PayWhitelist::on() && ! \App\Support\PayWhitelist::allows($request->user())) {
            config(['services.payments.driver' => 'disabled']);
        }

        if (! TestMode::on()) {
            return $next($request);
        }

        // Уведомление Robokassa об оплате (ResultURL) приходит с её серверов, а не с разрешённого IP; оно проверяется подписью
        // Адреса симулятора нагрузки (/_lt/*) сами закрыты токеном, LOADTEST_ENABLED и тестовым режимом (LoadTest\Gate),
        // поэтому ограничение по IP их не касается: нагрузку часто подают с другой машины
        if (TestMode::restrictIps() && ! $request->is('up', 'payments/robokassa/result', 'payments/robokassa/result2', '_lt/*') && ! TestMode::ipAllowed((string) $request->ip())) {
            abort(403, 'Тестовый доступ: с вашего адреса сайт закрыт.');
        }

        if (TestMode::fakePayments() && config('services.payments.driver') !== 'disabled') {
            config(['services.payments.driver' => 'fake']);
        }

        return $next($request);
    }
}
