<?php

namespace App\Services;

use App\Models\City;
use Dadata\DadataClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Определение города по IP через DaData (iplocate) + подсказки городов (suggest/address).
 * Ответы кэшируются (Redis/database — что указано в CACHE_STORE).
 */
class GeoService
{
    private ?DadataClient $client = null;

    public function enabled(): bool
    {
        return filled(config('services.dadata.token'));
    }

    /**
     * @return array{city: ?City, detected: bool}
     *   detected=false — DaData вернула location: null (или ошибка), подставлен город по умолчанию.
     */
    public function detect(?string $ip): array
    {
        $location = $this->locate($ip);
        $city = $location ? $this->resolveCity($location['data'] ?? []) : null;

        return $city
            ? ['city' => $city, 'detected' => true]
            : ['city' => $this->defaultCity(), 'detected' => false];
    }

    /** Сырой ответ DaData location (value, unrestricted_value, data) или null */
    public function locate(?string $ip): ?array
    {
        $ip = $this->normalizeIp($ip);
        if (! $ip || ! $this->enabled()) {
            return null;
        }

        // Cache::remember не кэширует null — заворачиваем в массив
        $cached = Cache::remember(
            'geo:ip:'.$ip,
            now()->addHours(config('services.dadata.ip_cache_hours', 24)),
            function () use ($ip) {
                try {
                    $res = $this->client()->iplocate($ip);
                    // dadata-php возвращает сразу location; на всякий случай поддержим полный ответ
                    if (is_array($res) && array_key_exists('location', $res)) {
                        $res = $res['location'];
                    }

                    return ['location' => is_array($res) ? $res : null];
                } catch (Throwable $e) {
                    Log::warning('DaData iplocate failed', ['ip' => $ip, 'error' => $e->getMessage()]);

                    return ['location' => null, 'error' => true];
                }
            }
        );

        // Ошибки сети не держим в кэше сутки
        if (! empty($cached['error'])) {
            Cache::forget('geo:ip:'.$ip);
        }

        return $cached['location'];
    }

    /**
     * Подсказки городов и населённых пунктов от DaData.
     *
     * @return array<int, array{name: string, region: ?string, fias_id: ?string, kladr_id: ?string, lat: ?string, lng: ?string, label: string}>
     */
    public function suggestCities(string $query, int $count = 7): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2 || ! $this->enabled()) {
            return [];
        }

        return Cache::remember('geo:suggest:'.md5(mb_strtolower($query)), now()->addDay(), function () use ($query, $count) {
            try {
                $items = $this->client()->suggest('address', $query, $count, [
                    'from_bound' => ['value' => 'city'],
                    'to_bound' => ['value' => 'settlement'],
                ]);
            } catch (Throwable $e) {
                Log::warning('DaData suggest failed', ['q' => $query, 'error' => $e->getMessage()]);

                return [];
            }

            return collect($items)->map(function ($s) {
                $d = $s['data'] ?? [];
                $name = $d['city'] ?? $d['settlement'] ?? null;
                if (! $name) {
                    return null;
                }

                return [
                    'name' => $name,
                    'region' => $d['region_with_type'] ?? null,
                    'fias_id' => $d['settlement_fias_id'] ?? $d['city_fias_id'] ?? null,
                    'kladr_id' => $d['settlement_kladr_id'] ?? $d['city_kladr_id'] ?? null,
                    'lat' => $d['geo_lat'] ?? null,
                    'lng' => $d['geo_lon'] ?? null,
                    'label' => $s['value'] ?? $name,
                ];
            })->filter()->unique('fias_id')->values()->all();
        });
    }

    /** Находит город в БД по ФИАС/названию или создаёт новый из данных DaData */
    public function resolveCity(array $data): ?City
    {
        $name = $data['city'] ?? $data['settlement'] ?? null;
        if (! $name) {
            return null;
        }

        $fias = $data['city_fias_id'] ?? $data['settlement_fias_id'] ?? $data['fias_id'] ?? null;
        $region = $data['region_with_type'] ?? $data['region'] ?? null;

        return $this->findOrCreate([
            'name' => $name,
            'region' => $region,
            'fias_id' => $fias,
            'kladr_id' => $data['city_kladr_id'] ?? $data['settlement_kladr_id'] ?? $data['kladr_id'] ?? null,
            'lat' => $data['geo_lat'] ?? null,
            'lng' => $data['geo_lon'] ?? null,
        ]);
    }

    public function findOrCreate(array $attrs): City
    {
        if (! empty($attrs['fias_id']) && $city = City::where('fias_id', $attrs['fias_id'])->first()) {
            return $city;
        }

        $byName = City::query()->whereRaw('lower(name) = ?', [mb_strtolower($attrs['name'])]);
        if (! empty($attrs['region'])) {
            $byName->where(fn ($q) => $q->whereNull('region')->orWhere('region', $attrs['region']));
        }
        if ($city = $byName->first()) {
            if (! $city->fias_id && ! empty($attrs['fias_id'])) {
                $city->update(array_filter($attrs));
            }

            return $city;
        }

        return City::create([
            ...$attrs,
            'slug' => City::uniqueSlug($attrs['name'], $attrs['region'] ?? null),
        ]);
    }

    /** null — если справочник городов пуст (сидер ещё не запускали); сайт при этом не падает */
    public function defaultCity(): ?City
    {
        return City::where('slug', config('services.dadata.default_city'))->first()
            ?? City::orderBy('sort')->first();
    }

    private function normalizeIp(?string $ip): ?string
    {
        if (! $ip) {
            return null;
        }

        $public = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);

        // Локалка/частная сеть: в dev подставляем GEO_DEBUG_IP
        return $public ?: (app()->isProduction() ? null : config('services.dadata.debug_ip'));
    }

    private function client(): DadataClient
    {
        return $this->client ??= new DadataClient(
            config('services.dadata.token'),
            config('services.dadata.secret')
        );
    }
}
