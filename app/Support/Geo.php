<?php

namespace App\Support;

use App\Models\GeoCity;
use App\Models\GeoRegion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Город посетителя. Порядок: подтверждённый выбор (cookie slj_city) → город из профиля пользователя →
 * город по IP (подсказка, если включён IP_CITY) → город по умолчанию. Подсказку посетитель подтверждает.
 * Видимость объявлений: «зона» = регион и связанные с ним (Москва ↔ Московская область, Санкт-Петербург ↔ Ленинградская,
 * Севастополь ↔ Крым). Исполнители, работающие удалённо, видны всем.
 */
class Geo
{
    public const COOKIE = 'slj_city';

    private ?GeoCity $resolved = null;
    private bool $confirmed = false;
    private bool $done = false;

    public function __construct(private Request $request)
    {
    }

    private function resolve(): void
    {
        if ($this->done) {
            return;
        }
        $this->done = true;

        // Город, который посетитель выбрал или подтвердил сам, важнее всего остального
        $id = (string) $this->request->cookie(self::COOKIE);
        if ($id !== '' && \Illuminate\Support\Str::isUlid($id) && ($city = GeoCity::with('region')->find($id))) {
            [$this->resolved, $this->confirmed] = [$city, true];
            return;
        }

        // Исключение администратора: для этого IP город задан принудительно (тесты, свои адреса).
        // Работает как значение по умолчанию: город, который посетитель выбрал сам (cookie), важнее.
        if (config('slonj.ip_city.enabled')) {
            $row = \App\Models\IpCity::lookup($this->request->ip());

            if ($row?->forced && $row->confirmed_city_id && ($city = GeoCity::with('region')->find($row->confirmed_city_id))) {
                [$this->resolved, $this->confirmed] = [$city, true];
                return;
            }
        }

        $user = $this->request->user();
        if ($user?->city_id && ($city = GeoCity::with('region')->find($user->city_id))) {
            [$this->resolved, $this->confirmed] = [$city, true];
            return;
        }

        // Город, определённый по IP (или подтверждённый ранее с этого IP): только подсказка, пока посетитель не подтвердил
        if (config('slonj.ip_city.enabled')) {
            $row = \App\Models\IpCity::lookup($this->request->ip());
            $id = $row?->confirmed_city_id ?: $row?->geo_city_id;

            if ($id && ($city = GeoCity::with('region')->find($id))) {
                $this->resolved = $city;
                return;
            }
        }

        // Не определился: до подтверждения предлагается город по умолчанию
        $name = (string) config('slonj.geo.default_city', 'Москва');

        $this->resolved = GeoCity::with('region')->where('name', $name)->first()
            ?? GeoCity::with('region')->where('name', config('slonj.geo.default_city', 'Москва'))->first();
    }

    public function city(): ?GeoCity
    {
        $this->resolve();

        return $this->resolved;
    }

    /** Посетитель подтвердил город (или он взят из профиля). */
    public function confirmed(): bool
    {
        $this->resolve();

        return $this->confirmed;
    }

    public function zone(): ?string
    {
        return $this->city()?->zone();
    }

    /** id городов зоны посетителя. */
    public function zoneCityIds(): array
    {
        $zone = $this->zone();

        if (! $zone) {
            return [];
        }

        return Cache::remember("geo.zone.{$zone}", 3600, fn () => GeoCity::whereIn('geo_region_id', GeoRegion::where('zone', $zone)->pluck('id'))->pluck('id')->all());
    }

    /** Города, которыми ограничивают списки: регион посетителя, а при включённом «Вся Россия» в админке — без ограничения. */
    public function listCityIds(): array
    {
        return SiteSettings::geoAll() ? [] : $this->zoneCityIds();
    }

    public function cityId(): ?string
    {
        return $this->city()?->id;
    }

    /**
     * SQL-ранг «свой город первым»: 0 — объявление в городе посетителя, 1 — остальные (область, соседние города, удалённые).
     * Ничего не добавляет, когда зона не ограничивает выдачу («Вся Россия») или город не определён.
     */
    public function rankFirst($query, string $cityColumnSql, bool $applies = true): void
    {
        $id = $this->cityId();

        if ($applies && $id) {
            $query->orderByRaw("case when {$cityColumnSql} = ? then 0 else 1 end", [$id]);
        }
    }

    /**
     * Второй уровень сортировки «Рядом»: сначала объявления региона посетителя, потом удалённые из других городов.
     * Вместе с rankFirst даёт порядок «мой город → область → онлайн из других городов».
     */
    public function rankZone($query, string $cityColumnSql, array $zoneIds): void
    {
        if (! $zoneIds) {
            return;
        }
        $in = implode(',', array_fill(0, count($zoneIds), '?'));
        $query->orderByRaw("case when {$cityColumnSql} in ({$in}) then 0 else 1 end", $zoneIds);
    }

    private ?array $zoneIdsMemo = null;

    /** Объявление в другом городе зоны посетителя (область, соседний город): для пометки «В области». */
    public function isNearby(?string $cityId): bool
    {
        $home = $this->cityId();

        if (! $home || ! $cityId || $cityId === $home) {
            return false;
        }

        return in_array($cityId, $this->zoneIdsMemo ??= $this->zoneCityIds(), true);
    }

    /** Дерево «регион → города» для выбора. */
    public static function tree()
    {
        return Cache::remember('geo.tree', 3600, fn () => GeoRegion::with('cities')->orderBy('name')->get());
    }
}
