<?php

namespace App\Support;

use App\Models\City;
use Illuminate\Support\Facades\Cookie;

/**
 * Текущий город посетителя.
 *   session: city.id, city.confirmed (подтвердил ли пользователь), city.detected (нашла ли DaData)
 *   cookie city_id: выбранный и подтверждённый город на 1 год
 */
class CurrentCity
{
    private static ?City $city = null;

    public static function get(): ?City
    {
        $id = session('city.id');
        if (! $id) {
            return null;
        }
        if (static::$city?->id === $id) {
            return static::$city;
        }

        return static::$city = City::find($id);
    }

    public static function id(): ?int
    {
        return session('city.id');
    }

    public static function isConfirmed(): bool
    {
        return (bool) session('city.confirmed', false);
    }

    public static function wasDetected(): bool
    {
        return (bool) session('city.detected', false);
    }

    /** Город определён автоматически, но ещё не подтверждён */
    public static function setGuess(City $city, bool $detected): void
    {
        session(['city.id' => $city->id, 'city.confirmed' => false, 'city.detected' => $detected]);
        static::$city = $city;
    }

    /** Пользователь подтвердил/выбрал город */
    public static function confirm(City $city): void
    {
        session(['city.id' => $city->id, 'city.confirmed' => true]);
        Cookie::queue('city_id', (string) $city->id, 60 * 24 * 365);
        static::$city = $city;
    }
}
