<?php

namespace App\Http\Middleware;

use App\Support\SiteSettings;
use Closure;
use Illuminate\Http\Request;

/**
 * Режим техработ из админки. Пока включён, всем посетителям отдаётся главная страница-заглушка, а любые другие адреса ведут на неё.
 * Пропускаем в /admin и на страницы входа только IP из списка разрешённых и уже вошедшего администратора (чтобы нельзя было заблокировать себя),
 * а также служебный адрес /up. Публичные страницы им тоже показывают заглушку: так видно, что видят посетители.
 */
class MaintenanceMode
{
    public function handle(Request $request, Closure $next)
    {
        // На отдельном домене админки нет ни заглушки, ни техработ: туда пускает AdminHost (только разрешённые IP)
        // Уведомления Robokassa об оплате приходят с её серверов и защищены подписью: заглушка и техработы их не блокируют,
        // иначе оплата, начатая до включения заглушки (или с разрешённого IP), не засчитается
        if ($request->is('up', 'payments/robokassa/result', 'payments/robokassa/result2') || SiteSettings::onAdminHost($request)) {
            return $next($request);
        }

        // Техработы важнее заглушки «скоро запуск»: если включены оба режима, посетители видят техработы
        if (! SiteSettings::maintenanceOn()) {
            return SiteSettings::comingSoonOn() ? $this->comingSoon($request, $next) : $next($request);
        }

        // Разрешённый IP и вошедший администратор получают только админку и вход; всё остальное, как у посетителей, ведёт на заглушку.
        // Галочка «Показывать сайт целиком разрешённым IP»: финальная проверка перед снятием заглушки
        if (SiteSettings::get('maintenance_ip_full') === '1' && SiteSettings::ipAllowed((string) $request->ip())) {
            return $next($request);
        }

        $privileged = SiteSettings::ipAllowed((string) $request->ip()) || $request->user()?->isAdmin();

        if ($privileged && $request->is('admin', 'admin/*', 'login', 'logout', 'two-factor', 'two-factor/*', 'livewire/*', 'forgot-password', 'reset-password/*', 'email/*', 'nav/badges')) {
            return $next($request);
        }

        if ($request->isMethod('GET') && $request->path() === '/') {
            $until = SiteSettings::maintenanceUntil();

            return response()->view('maintenance', [
                'until' => $until && $until->isFuture() && SiteSettings::maintenanceShowUntil() ? $until : null,
                'image' => SiteSettings::maintenanceImageUrl(),
                'message' => SiteSettings::get('maintenance_message'),
            ], 503)->header('Retry-After', $until && $until->isFuture() ? (string) max(60, now()->diffInSeconds($until)) : '3600');
        }

        if ($request->expectsJson() || ! $request->isMethod('GET')) {
            abort(503, 'Ведутся технические работы.');
        }

        return redirect('/');
    }

    /** Сайт-заглушка: одностраничник для всех посетителей; вход в админку — только с разрешённых IP и для вошедшего администратора. */
    private function comingSoon(Request $request, Closure $next)
    {
        $ip = (string) $request->ip();
        $allowed = SiteSettings::ipInRules($ip, SiteSettings::comingSoonIps());

        if ($allowed && SiteSettings::get('coming_soon_ip_full') === '1') {
            return $next($request);
        }

        if (($allowed || $request->user()?->isAdmin()) && $request->is('admin', 'admin/*', 'login', 'logout', 'two-factor', 'two-factor/*', 'livewire/*', 'forgot-password', 'reset-password/*', 'email/*', 'nav/badges')) {
            return $next($request);
        }

        if ($request->isMethod('GET') && $request->path() === '/') {
            $response = response()->view('coming-soon', ['launch' => SiteSettings::get('coming_soon_launch'), 'paletteCss' => \App\Support\ComingSoonPalettes::css(\App\Support\ComingSoonPalettes::selected())])
                ->header('X-Robots-Tag', 'noindex, nofollow')
                ->header('Cache-Control', 'no-store');

            // Заглушка отвечает раньше остальных обработчиков, поэтому учёт посетителей и определение города по IP запускаем здесь:
            // город определяется один раз на IP (дальше берётся из базы), визит попадает в статистику без хранения самого IP
            return app(TrackVisit::class)->handle($request, fn ($r) => app(DetectIpCity::class)->handle($r, fn () => $response));
        }

        // Подтверждение визита из браузера (скрипт на заглушке)
        if ($request->is('_v') && $request->isMethod('POST')) {
            return $next($request);
        }

        // Боты и скрипты, которые перебирают адреса за заглушкой, тоже попадают в журнал ботов
        $this->logBot($request, $request->expectsJson() || ! $request->isMethod('GET') ? 503 : 302);

        if ($request->expectsJson() || ! $request->isMethod('GET')) {
            abort(503, 'Сайт скоро откроется.');
        }

        return redirect('/');
    }

    private function logBot(Request $request, int $status): void
    {
        try {
            $cls = \App\Support\UserAgent::classify($request);
            if ($cls['kind'] !== 'human' && config('slonj.bots.log', true)) {
                \App\Models\BotAgent::record($request, $cls, $status);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
