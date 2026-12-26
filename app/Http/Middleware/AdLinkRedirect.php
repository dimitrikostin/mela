<?php

namespace App\Http\Middleware;

use App\Models\AdLink;
use App\Models\AdLinkClick;
use App\Models\IpCity;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Рекламные ссылки ?pid=КОД: считаем переход (время, город) и перенаправляем на ту же страницу без pid.
 * Боты не учитываются. Код запоминается в cookie на 30 дней, чтобы отнести к ссылке и регистрацию.
 */
class AdLinkRedirect
{
    public function handle(Request $request, Closure $next): Response
    {
        $pid = $request->query('pid');

        if (! $request->isMethod('GET') || ! is_string($pid) || $pid === '' || $request->ajax() || $request->header('X-Livewire')) {
            return $next($request);
        }

        try {
            $this->count($request, $pid);
        } catch (Throwable $e) {
            report($e); // учёт не должен ломать переход
        }

        return redirect()->to($request->fullUrlWithoutQuery(['pid']));
    }

    private function count(Request $request, string $pid): void
    {
        $code = strtolower(trim($pid));
        $ua = (string) $request->userAgent();

        if (! preg_match('/^[a-z0-9]{6,40}$/', $code) || $ua === '' || preg_match('/bot|crawl|spider|slurp|preview|headless|monitor|curl|wget/i', $ua)) {
            return;
        }

        $link = AdLink::where('code', $code)->first();

        if (! $link || ! $link->is_active) {
            return;
        }

        $geo = config('slonj.ip_city.enabled') ? IpCity::lookup($request->ip()) : null;

        AdLinkClick::create([
            'ad_link_id' => $link->id,
            'clicked_at' => now(),
            'city' => $geo?->city,
            'region' => $geo?->region,
            'country_iso' => $geo?->country_iso,
            'is_unique' => $request->cookie(AdLink::COOKIE) !== $link->code,
        ]);

        // Следующий просмотр начнёт новый визит, привязанный к этой ссылке (см. TrackVisit)
        $request->session()->put('slj_ad', $link->id);
        Cookie::queue(Cookie::make(AdLink::COOKIE, $link->code, 60 * 24 * 30, '/', null, $request->isSecure(), true, false, 'lax'));
    }
}
