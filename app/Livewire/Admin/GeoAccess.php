<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AccessLog;
use App\Models\GeoCity;
use App\Models\IpCity;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Страны и IP')]
class GeoAccess extends Component
{
    use RequiresAdmin, Flashes;

    public bool $enabled = false;
    public string $allowed = 'RU';
    public string $url = '';
    public bool $unknown = false;

    // Исключения по IP
    public string $ovIp = '';
    public string $ovQuery = '';
    public string $ovCityId = '';
    public string $ovNote = '';

    public function mount(): void
    {
        $this->ovIp = (string) request()->ip();
        $this->enabled = SiteSettings::get('geo_redirect_on') === '1';
        $this->allowed = (string) SiteSettings::get('geo_allowed', 'RU');
        $this->url = (string) SiteSettings::get('geo_redirect_url', '');
        $this->unknown = SiteSettings::get('geo_redirect_unknown') === '1';
    }

    public function save(): void
    {
        $codes = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', strtoupper($this->allowed)) ?: [])));

        if ($this->enabled) {
            if (! $codes) {
                $this->addError('allowed', 'Укажите хотя бы одну страну, например RU.');
                return;
            }
            foreach ($codes as $c) {
                if (! preg_match('/^[A-Z]{2}$/', $c)) {
                    $this->addError('allowed', "«{$c}» — не код страны. Нужны две латинские буквы, например RU или BY (для Великобритании — GB).");
                    return;
                }
            }
            if (! filter_var($this->url, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $this->url)) {
                $this->addError('url', 'Укажите полный адрес, например https://example.com/.');
                return;
            }
            if (parse_url($this->url, PHP_URL_HOST) === request()->getHost()) {
                $this->addError('url', 'Адрес не должен вести на этот же сайт, иначе посетитель зациклится.');
                return;
            }
        }

        $this->resetErrorBag();
        SiteSettings::set('geo_redirect_on', $this->enabled ? '1' : '0');
        SiteSettings::set('geo_allowed', implode(',', $codes));
        SiteSettings::set('geo_redirect_url', trim($this->url));
        SiteSettings::set('geo_redirect_unknown', $this->unknown ? '1' : '0');
        $this->allowed = implode(', ', $codes);

        AccessLog::record('admin.settings', null, 'geo_redirect', null, ['on' => $this->enabled, 'allowed' => $codes, 'unknown' => $this->unknown]);
        $this->ok($this->enabled ? 'Сохранено. Перенаправление включено.' : 'Сохранено. Перенаправление выключено.');
    }

    public function pickCity(string $id): void
    {
        $this->ovCityId = $id;
        $this->ovQuery = (string) GeoCity::find($id)?->name;
    }

    public function updatedOvQuery(): void
    {
        $this->ovCityId = '';
    }

    public function addOverride(): void
    {
        $ip = trim($this->ovIp);

        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            $this->addError('ovIp', 'Введите корректный IP-адрес, например 127.0.0.1 или 203.0.113.5.');
            return;
        }

        $city = GeoCity::find($this->ovCityId);

        if (! $city) {
            $this->addError('ovQuery', 'Найдите город и выберите его из списка.');
            return;
        }

        $this->resetErrorBag();
        $row = IpCity::firstOrNew(['ip' => $ip]);
        $row->forceFill(['forced' => true, 'confirmed_city_id' => $city->id, 'confirmed_at' => now(), 'note' => mb_substr(trim($this->ovNote), 0, 160) ?: null])->save();

        AccessLog::record('admin.settings', null, 'ip_override', null, ['ip' => $ip, 'city' => $city->name]);
        $this->ovQuery = $this->ovCityId = $this->ovNote = '';
        $this->ok("Для {$ip} всегда показывается город «{$city->name}».");
    }

    public function removeOverride(string $ip): void
    {
        $row = IpCity::find($ip);

        if ($row?->forced) {
            // Исключение снимается; сохранённый по IP ответ сервиса остаётся
            $row->forceFill(['forced' => false, 'confirmed_city_id' => null, 'note' => null])->save();
            AccessLog::record('admin.settings', null, 'ip_override_removed', null, ['ip' => $ip]);
            $this->ok("Исключение для {$ip} снято.");
        }
    }

    public function render()
    {
        return view('livewire.admin.geo-access', [
            'today' => (int) Cache::get('georedirect.'.now()->format('Ymd'), 0),
            'yesterday' => (int) Cache::get('georedirect.'.now()->subDay()->format('Ymd'), 0),
            'ipCity' => \App\Services\IpCityService::enabled(),
            'matches' => ($this->ovCityId === '' && mb_strlen(trim($this->ovQuery)) >= 2)
                ? GeoCity::with('region:id,name')->where('name', 'ilike', trim($this->ovQuery).'%')->orderBy('name')->limit(8)->get() : collect(),
            'overrides' => IpCity::where('forced', true)->orderBy('ip')->get()->each(fn ($r) => $r->setRelation('forcedCity', GeoCity::with('region:id,name')->find($r->confirmed_city_id))),
        ]);
    }
}
