<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Переходный помощник на время пересборки: адреса разделов slonj (вакансии, услуги, заявки, исполнители),
 * которых на мена.рф уже нет. Возвращает адрес, если маршрут есть, иначе «#», чтобы страница не падала.
 * Все вызовы — код, который заменят объекты недвижимости и новые тарифы (этапы 2 и 5) и затем удалят вместе с этим классом.
 */
class LegacyRoute
{
    public static function url(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return Route::has($name) ? route($name, $parameters, $absolute) : '#';
    }
}
