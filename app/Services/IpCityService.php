<?php

namespace App\Services;

use App\Models\GeoCity;
use App\Models\GeoRegion;
use App\Models\IpCity;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Определение города по IP через DaData (iplocate). На один IP — не более одного запроса к сервису:
 * результат (в том числе «город не определён») сохраняется в ip_cities, повторно сервис не вызывается.
 * Сбой сервиса ничего не сохраняет, но повторная попытка для этого IP откладывается на 15 минут.
 *
 * Сопоставление со справочником: названия сравниваются без учёта регистра, ё/е, дефисов, скобок и лишних пробелов.
 * Если города (населённого пункта) из ответа в справочнике нет, а регион найден и страна — Россия,
 * город добавляется в этот регион (с отметкой auto_added_at, видно в админке «Города и регионы»).
 */
class IpCityService
{
    private const URL = 'https://suggestions.dadata.ru/suggestions/api/4_1/rs/iplocate/address';

    public static function enabled(): bool
    {
        return (bool) config('slonj.ip_city.enabled') && (string) config('slonj.ip_city.key') !== '';
    }

    /** Адрес, для которого стоит спрашивать сервис: публичный, а при IP_CITY_LOCAL=true — любой (проверка ключей на localhost). */
    public static function queryable(?string $ip): bool
    {
        return self::isPublicIp($ip) || ($ip && config('slonj.ip_city.query_private') && filter_var($ip, FILTER_VALIDATE_IP) !== false);
    }

    public static function isPublicIp(?string $ip): bool
    {
        return $ip && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /** Возвращает запись для IP, при необходимости один раз спрашивая сервис. */
    public function ensure(string $ip): ?IpCity
    {
        if (! self::enabled()) {
            return null;
        }

        if ($row = IpCity::lookup($ip)) {
            if ($row->updated_at && $row->updated_at->lt(now()->subDay())) {
                $row->touch(); // срок хранения считается с последнего обращения
            }

            return $row;
        }

        if (! self::queryable($ip)) {
            return null;
        }

        if (Cache::has("ipcity.fail.$ip")) {
            return null;
        }

        // Блокировка: два одновременных первых запроса с одного IP не должны дать два обращения к сервису
        $lock = Cache::lock("ipcity.lock.$ip", 10);

        if (! $lock->get()) {
            return null;
        }

        try {
            if ($row = IpCity::lookup($ip)) {
                return $row;
            }

            return $this->fetch($ip);
        } finally {
            $lock->release();
        }
    }

    private function fetch(string $ip): ?IpCity
    {
        try {
            $headers = ['Authorization' => 'Token '.config('slonj.ip_city.key'), 'Accept' => 'application/json'];

            if ($secret = (string) config('slonj.ip_city.secret')) {
                $headers['X-Secret'] = $secret;
            }

            $res = Http::withHeaders($headers)->connectTimeout(5)->timeout(10)->get(self::URL, ['ip' => $ip]);
        } catch (Throwable $e) {
            Cache::put("ipcity.fail.$ip", 1, now()->addMinutes(15));
            Log::warning('ip-city: сервис недоступен: '.$e->getMessage());

            return null;
        }

        if (! $res->successful()) {
            Cache::put("ipcity.fail.$ip", 1, now()->addMinutes(15));
            Log::warning('ip-city: ответ сервиса '.$res->status());

            return null;
        }

        $data = (array) data_get($res->json(), 'location.data', []);
        $city = $data['city'] ?? $data['settlement'] ?? null;
        $region = $data['region_with_type'] ?? null;
        $found = $city !== null || $region !== null;

        try {
            return IpCity::create([
            'ip' => $ip,
            'found' => $found,
            'city' => $city ? mb_substr($city, 0, 120) : null,
            'region' => $region ? mb_substr($region, 0, 120) : null,
            'region_iso' => $data['region_iso_code'] ?? null,
            'country_iso' => isset($data['country_iso_code']) ? mb_substr($data['country_iso_code'], 0, 2) : null,
            'geo_city_id' => $found ? $this->resolveCity($data)?->id : null,
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return IpCity::find($ip); // параллельный запрос с этого же IP уже записал строку
        }
    }

    /**
     * Заново сопоставляет сохранённые ответы со справочником (без запросов к DaData): после правок справочника
     * или для адресов, определённых до появления нестрогого сравнения. Город, выбранный посетителем, не трогает.
     *
     * @return array{checked:int,changed:int,added:int}
     */
    public function rematchAll(): array
    {
        $stat = ['checked' => 0, 'changed' => 0, 'added' => 0];
        $before = GeoCity::whereNotNull('auto_added_at')->count();

        IpCity::where('found', true)->where(fn ($q) => $q->whereNotNull('city')->orWhereNotNull('region'))
            ->orderBy('ip')->chunk(500, function ($rows) use (&$stat) {
                foreach ($rows as $row) {
                    $stat['checked']++;
                    $d = ['city' => $row->city, 'region_with_type' => $row->region, 'country_iso_code' => $row->country_iso];
                    $id = $this->resolveCity($d)?->id;
                    $foreign = $row->country_iso && ! self::isRussia($d);

                    // Город России не сбрасываем, если новое сопоставление ничего не дало; другой стране привязка не нужна
                    if (($id || $foreign) && $id !== $row->geo_city_id) {
                        $row->forceFill(['geo_city_id' => $id])->saveQuietly();
                        $stat['changed']++;
                    }
                }
            });

        $stat['added'] = GeoCity::whereNotNull('auto_added_at')->count() - $before;

        return $stat;
    }

    public static function isRussia(array $d): bool
    {
        return ($d['country'] ?? null) === 'Россия' || strtoupper((string) ($d['country_iso_code'] ?? '')) === 'RU';
    }

    /** Название для сравнения: строчные буквы, ё → е, всё кроме букв и цифр → один пробел. */
    public static function norm(?string $s): string
    {
        $s = str_replace('ё', 'е', mb_strtolower((string) $s));

        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s));
    }

    /** Город из справочника по ответу DaData; при необходимости добавляет его в справочник (только Россия). */
    private function resolveCity(array $d): ?GeoCity
    {
        $name = trim((string) ($d['city'] ?? $d['settlement'] ?? ''));
        $key = self::norm($name);
        $region = $this->findRegion($d);
        $russia = self::isRussia($d);

        // Другая страна: к справочнику (города России) не привязываем, адрес виден в админке в списке «Другие страны»
        if (! $russia && (($d['country'] ?? null) !== null || ($d['country_iso_code'] ?? null) !== null)) {
            return null;
        }

        if ($key !== '') {
            $ids = $this->cityIndex()[$key] ?? [];
            $candidates = $ids ? GeoCity::with('region')->whereIn('id', $ids)->orderByDesc('is_center')->orderBy('sort')->get() : collect();

            if ($region) {
                if ($c = $candidates->firstWhere('geo_region_id', $region->id)) {
                    return $c;
                }

                // Населённого пункта нет в этом регионе: добавляем, если это Россия (одноимённый город в другом регионе — другой город)
                if ($russia && mb_strlen($name) >= 2) {
                    return $this->addCity($region, $name);
                }
            } elseif ($candidates->isNotEmpty()) {
                return $candidates->first(); // регион не распознан: берём совпадение по названию
            }
        }

        // Населённый пункт не указан (или не Россия): центр региона
        if ($region) {
            return GeoCity::with('region')->where('geo_region_id', $region->id)->orderByDesc('is_center')->orderBy('sort')->first();
        }

        return null;
    }

    /** Регион справочника по ответу DaData: «Респ Татарстан» → «Республика Татарстан», «г Москва» → «Москва» и т. п. */
    private function findRegion(array $d): ?GeoRegion
    {
        $full = self::norm($d['region_with_type'] ?? null);
        $short = self::norm($d['region'] ?? null);

        if ($short === '' && $full !== '') {
            // Из сохранённого region_with_type убираем сокращения типа региона
            $short = trim((string) preg_replace('/(^|\s)(респ|республика|обл|область|г|город|ао|аобл|автономный округ)(?=\s|$)/u', ' ', $full));
            $short = trim((string) preg_replace('/\s+/u', ' ', $short));
        }

        if ($full === '' && $short === '') {
            return null;
        }

        $regions = GeoRegion::all(['id', 'name', 'zone'])->map(fn ($r) => [$r, self::norm($r->name)]);

        // 1) полное совпадение названия
        foreach ($regions as [$r, $n]) {
            if ($n === $full || $n === $short) {
                return $r;
            }
        }

        // 2) одно название целыми словами входит в другое: «татарстан» ⊂ «республика татарстан», «кемеровская область» ⊂ «кемеровская область кузбасс»
        $inside = fn (string $a, string $b) => $a !== '' && $b !== '' && str_contains(' '.$b.' ', ' '.$a.' ');
        $hits = $regions->filter(fn ($x) => $inside($short, $x[1]) || $inside($x[1], $short) || $inside($x[1], $full));

        return $hits->sortBy(fn ($x) => mb_strlen($x[1]))->first()[0] ?? null;
    }

    /** @return array<string, array<int,string>> нормализованное название → id городов */
    private function cityIndex(): array
    {
        return Cache::remember('geo.city_index', 600, function () {
            $map = [];
            foreach (GeoCity::query()->get(['id', 'name']) as $c) {
                $map[self::norm($c->name)][] = $c->id;
            }

            return $map;
        });
    }

    private function addCity(GeoRegion $region, string $name): ?GeoCity
    {
        $name = mb_substr($name, 0, 120);

        try {
            $city = GeoCity::firstOrCreate(['geo_region_id' => $region->id, 'name' => $name], [
                'is_center' => false, 'sort' => ((int) GeoCity::where('geo_region_id', $region->id)->max('sort')) + 10, 'auto_added_at' => now(),
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            $city = GeoCity::where('geo_region_id', $region->id)->where('name', $name)->first();
        }

        if ($city?->wasRecentlyCreated) {
            Log::info('ip-city: в справочник добавлен город «'.$name.'» ('.$region->name.')');
            Cache::forget('geo.tree');
            Cache::forget("geo.zone.{$region->zone}");
            Cache::forget('geo.city_index');
        }

        return $city?->loadMissing('region');
    }
}
