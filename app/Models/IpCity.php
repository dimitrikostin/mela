<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Город, определённый по IP-адресу (первичный ключ — IP). Хранится до 12 месяцев с последнего обращения. */
class IpCity extends Model
{
    protected $primaryKey = 'ip';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['found' => 'boolean', 'forced' => 'boolean', 'confirmed_at' => 'datetime'];
    }

    /** Только чтение из базы, без обращения к стороннему сервису. */
    public static function lookup(?string $ip): ?self
    {
        if (! $ip) {
            return null;
        }

        return static::find($ip);
    }

    /** Запоминает город, который подтвердил или выбрал посетитель с этого IP. */
    public static function bind(?string $ip, string $cityId): void
    {
        if (! $ip || ! config('slonj.ip_city.enabled') || ! filter_var($ip, FILTER_VALIDATE_IP)) {
            return;
        }

        // Одним запросом: за одним IP (офис, мобильная сеть) могут одновременно выбирать город несколько человек, и два «создать» подряд
        // давали ошибку уникального ключа. Если для IP город задан администратором (forced), строку не меняем.
        \Illuminate\Support\Facades\DB::statement(
            'insert into ip_cities (ip, found, confirmed_city_id, confirmed_at, created_at, updated_at) values (?, false, ?, ?, ?, ?) '
            .'on conflict (ip) do update set confirmed_city_id = excluded.confirmed_city_id, confirmed_at = excluded.confirmed_at, updated_at = excluded.updated_at '
            .'where ip_cities.forced is not true',
            [$ip, $cityId, now(), now(), now()]
        );
    }
}
