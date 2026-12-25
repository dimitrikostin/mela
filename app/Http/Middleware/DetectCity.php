<?php

namespace App\Http\Middleware;

use App\Models\City;
use App\Services\GeoService;
use App\Support\CurrentCity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Один раз за сессию определяет город:
 *  1) cookie city_id — пользователь уже выбирал город раньше;
 *  2) иначе DaData iplocate по IP. Если location = null — город по умолчанию (Москва)
 *     и в шапке показывается «Ваш город — Москва?».
 */
class DetectCity
{
    public function __construct(private GeoService $geo) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('city.id')) {
            $this->detect($request);
        }

        return $next($request);
    }

    private function detect(Request $request): void
    {
        $cookieId = $request->cookie('city_id');
        if ($cookieId && $city = City::find((int) $cookieId)) {
            CurrentCity::confirm($city);

            return;
        }

        // Ботам не тратим лимиты DaData
        $result = $this->isBot($request)
            ? ['city' => $this->geo->defaultCity(), 'detected' => false]
            : $this->geo->detect($request->ip());

        // Пустой справочник городов — просто работаем без города, попробуем на следующем запросе
        if ($result['city']) {
            CurrentCity::setGuess($result['city'], $result['detected']);
        }
    }

    private function isBot(Request $request): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|yandex|google|bing|curl|wget/i', (string) $request->userAgent());
    }
}
