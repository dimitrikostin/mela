<?php

namespace App\Http\Middleware;

use App\Models\BotAgent;
use App\Models\SiteVisit;
use App\Support\UserAgent;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Учёт посещений сайта без хранения IP.
 * Посетитель = случайный идентификатор в cookie (2 года). Визит = серия просмотров с паузой не более 30 минут.
 * Устройство человека сохраняется обезличенно (тип, семейство браузера и ОС). Боты, скрипты и подозрительные клиенты
 * в статистику посещений не попадают — они пишутся отдельно, с IP и User-Agent (BotAgent), для защиты сайта.
 */
class TrackVisit
{
    private const SESSION_GAP = 1800;
    private const WRITE_EVERY = 30;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $cls = $this->excluded($request) ? null : UserAgent::classify($request);

            if ($cls && $cls['kind'] !== 'human') {
                if (config('slonj.bots.log', true)) {
                    BotAgent::record($request, $cls, $response->getStatusCode());
                }
            } elseif ($cls && $this->shouldTrack($request, $response)) {
                $this->track($request);
            }
        } catch (Throwable $e) {
            report($e); // аналитика не должна ронять сайт
        }

        return $response;
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $request->ajax() || $request->expectsJson() || ! $response->isSuccessful()) {
            return false;
        }

        return ! $request->user()?->isAdmin();
    }

    /** Служебные адреса и администраторы не учитываются ни как посетители, ни как боты. */
    private function excluded(Request $request): bool
    {
        if ($request->is('admin', 'admin/*', 'livewire*', 'up', 'payments/*', '_v', '_lt/*', 'error-report')) {
            return true;
        }

        return (bool) $request->user()?->isAdmin();
    }

    private function track(Request $request): void
    {
        $vid = $request->cookie('slj_vid');
        $isNew = false;

        if (! is_string($vid) || ! preg_match('/^[a-f0-9\-]{36}$/', $vid)) {
            $vid = (string) Str::uuid();
            $isNew = true;
        }

        Cookie::queue(Cookie::make('slj_vid', $vid, 60 * 24 * 730, '/', null, $request->isSecure(), true, false, 'lax'));

        $session = $request->session();
        $state = $session->get('slj_visit');
        $userId = $request->user()?->id;

        // Пришли по рекламной ссылке (?pid=): всегда начинаем новый визит, привязанный к ней
        $adId = $session->pull('slj_ad');

        if (! $adId && is_array($state) && now()->timestamp - ($state['at'] ?? 0) < self::SESSION_GAP) {
            // Просмотр внутри текущего визита: в базу пишем не на каждую страницу, а не чаще раза в 30 секунд (страницы копятся в сессии).
            // Так при большом числе одновременных посетителей аналитика не нагружает диск и не создаёт очередь на обновление строк.
            $pend = (int) ($state['pend'] ?? 0) + 1;
            $flushAt = (int) ($state['w'] ?? 0);
            $new = $state;
            $new['at'] = now()->timestamp;

            if (now()->timestamp - $flushAt >= self::WRITE_EVERY) {
                $update = ['pages' => DB::raw('pages + '.$pend), 'last_seen_at' => now()];
                if ($userId) {
                    $update['user_id'] = $userId;
                }
                $n = SiteVisit::whereKey($state['id'])->where('visitor_id', $vid)->update($update);
                $new['pend'] = 0;
                $new['w'] = now()->timestamp;

                if ($n === 0) {
                    $session->forget('slj_visit'); // визит удалён: начнём новый при следующем просмотре
                }
            } else {
                $new['pend'] = $pend;
            }

            if ($session->has('slj_visit')) {
                $session->put('slj_visit', $new);
            }
            $this->countMinute(false);

            return;
        }

        $refHost = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST) ?: null;
        if ($refHost === $request->getHost()) {
            $refHost = null;
        }

        // Город и регион по IP (из базы, без обращения к сервису); сам IP в статистике не сохраняется
        $geo = config('slonj.ip_city.enabled') ? \App\Models\IpCity::lookup($request->ip()) : null;

        $dev = UserAgent::device((string) $request->userAgent());

        $visit = SiteVisit::create([
            'device' => $dev['device'],
            'browser' => $dev['browser'],
            'os' => $dev['os'],
            'vendor' => UserAgent::vendor((string) $request->userAgent(), $request->header('Sec-CH-UA-Model')),
            'js_ok' => false,
            'visitor_id' => $vid,
            'user_id' => $userId,
            'is_new' => $isNew,
            'landing_path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 255),
            'referer_host' => $refHost ? mb_substr($refHost, 0, 120) : null,
            'city' => $geo?->city,
            'region' => $geo?->region,
            'country_iso' => $geo?->country_iso,
            'city_chosen' => (new \App\Support\Geo($request))->city()?->name,
            'ad_link_id' => $adId ?: null,
            'pages' => 1,
            'started_at' => now(),
            'last_seen_at' => now(),
        ]);

        $session->put('slj_visit', ['id' => $visit->id, 'at' => now()->timestamp, 'w' => now()->timestamp, 'pend' => 0]);
        $this->countMinute(true);
    }

    /**
     * Просмотры и новые визиты по минутам. Считаем в быстром файловом кэше, а в базу переносит traffic:flush раз в минуту:
     * иначе все посетители одновременно обновляют одну и ту же строку базы и выстраиваются в очередь.
     */
    private function countMinute(bool $newVisit): void
    {
        $minute = now()->startOfMinute()->format('YmdHi');
        $store = \Illuminate\Support\Facades\Cache::store(config('cache.default') === 'database' ? 'file' : null);

        $store->add("tm:{$minute}:v", 0, 900);
        $store->increment("tm:{$minute}:v");

        if ($newVisit) {
            $store->add("tm:{$minute}:n", 0, 900);
            $store->increment("tm:{$minute}:n");
        }

        // Страховка, если планировщик не запущен: раз в 3 минуты сбрасываем накопленное сами
        if ($store->add('tm:flush-guard', 1, 180)) {
            \App\Console\Commands\FlushTraffic::flush();
        }
    }
}
