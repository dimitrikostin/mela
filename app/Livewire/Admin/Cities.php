<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\GeoCity;
use App\Models\GeoRegion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;
use App\Livewire\Concerns\UsesPager;

#[Title('Города и регионы')]
class Cities extends Component
{
    use RequiresAdmin, Flashes, UsesPager;

    public string $search = '';
    public string $regionFilter = '';
    public bool $autoOnly = false;

    public ?string $editingId = null;
    public string $editName = '';
    public string $editIn = '';
    public string $editRegion = '';
    public bool $editCenter = false;

    public string $newName = '';
    public string $newRegion = '';
    public bool $newCenter = false;

    public string $newRegionName = '';
    public string $newRegionZone = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRegionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAutoOnly(): void
    {
        $this->resetPage();
    }

    /** Все объявления по всей России для всех посетителей (вкл/выкл) */
    public function toggleGeoAll(): void
    {
        $on = ! \App\Support\SiteSettings::geoAll();
        \App\Support\SiteSettings::set('geo_all', $on ? '1' : '0');
        \App\Models\AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'geo.all.'.($on ? 'on' : 'off'), 'subject_type' => 'site', 'subject_id' => 'geo', 'details' => []]);
        $this->ok($on ? 'Включено: все посетители видят объявления по всей России.' : 'Выключено: сначала объявления региона посетителя, при нехватке — вся Россия.');
    }

    /** Пересопоставить города по IP со справочником (без запросов к DaData). */
    public function rematchIp(): void
    {
        $r = app(\App\Services\IpCityService::class)->rematchAll();
        $this->flush();
        $this->ok("Проверено адресов: {$r['checked']}, привязано заново: {$r['changed']}, добавлено городов: {$r['added']}.");
    }

    private function flush(): void
    {
        Cache::forget('geo.tree');
        Cache::forget('geo.city_index');
        foreach (GeoRegion::distinct()->pluck('zone') as $zone) {
            Cache::forget("geo.zone.{$zone}");
        }
    }

    public function startEdit(string $id): void
    {
        $c = GeoCity::findOrFail($id);
        $this->editingId = $c->id;
        $this->editName = $c->name;
        $this->editIn = (string) $c->name_in;
        $this->editRegion = (string) $c->geo_region_id;
        $this->editCenter = $c->is_center;
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
    }

    public function saveEdit(): void
    {
        $this->validate([
            'editName' => 'required|string|min:2|max:120',
            'editIn' => ['nullable', 'string', 'max:140', 'regex:/^(в|во) \S/u'],
            'editRegion' => 'required|ulid|exists:geo_regions,id',
        ], ['editIn.regex' => 'Форма «в городе» начинается с «в » или «во », например «во Владимире».'], ['editName' => 'название', 'editRegion' => 'регион', 'editIn' => 'в городе']);

        $c = GeoCity::findOrFail($this->editingId);
        $name = trim($this->editName);

        if (GeoCity::where('geo_region_id', $this->editRegion)->where('id', '!=', $c->id)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists()) {
            $this->fail('В этом регионе такой город уже есть.');
            return;
        }

        $c->update(['name' => $name, 'geo_region_id' => $this->editRegion, 'is_center' => $this->editCenter, 'name_in' => trim($this->editIn) ?: null]);
        Cache::forget('seo.sitemap');
        // Текстовое название города в профилях и заявках держим в соответствии со справочником
        DB::table('executor_profiles')->where('city_id', $c->id)->update(['city' => $name]);
        DB::table('service_requests')->where('city_id', $c->id)->update(['city' => $name]);
        DB::table('vacancies')->where('city_id', $c->id)->update(['city' => $name]);

        $this->editingId = null;
        $this->flush();
        $this->ok('Город сохранён.');
    }

    public function addCity(): void
    {
        $this->validate([
            'newName' => 'required|string|min:2|max:120',
            'newRegion' => 'required|ulid|exists:geo_regions,id',
        ], ['newRegion.required' => 'Выберите регион.'], ['newName' => 'название']);

        $name = trim($this->newName);

        if (GeoCity::where('geo_region_id', $this->newRegion)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists()) {
            $this->fail('В этом регионе такой город уже есть.');
            return;
        }

        GeoCity::create([
            'geo_region_id' => $this->newRegion, 'name' => $name, 'is_center' => $this->newCenter,
            'sort' => ((int) GeoCity::where('geo_region_id', $this->newRegion)->max('sort')) + 10,
        ]);

        $this->reset(['newName', 'newCenter']);
        $this->flush();
        $this->ok('Город добавлен.');
    }

    public function deleteCity(string $id): void
    {
        $c = GeoCity::findOrFail($id);
        $used = DB::table('users')->where('city_id', $id)->count()
            + DB::table('executor_profiles')->where('city_id', $id)->count()
            + DB::table('service_requests')->where('city_id', $id)->count()
            + DB::table('vacancies')->where('city_id', $id)->count();

        if ($used > 0) {
            $this->fail("Город используется ({$used}): удалить нельзя, чтобы не потерять данные. Можно переименовать.");
            return;
        }

        $c->delete();
        $this->flush();
        $this->ok('Город удалён.');
    }

    public function addRegion(): void
    {
        $this->validate(['newRegionName' => 'required|string|min:2|max:120|unique:geo_regions,name', 'newRegionZone' => 'nullable|string|max:40'], [
            'newRegionName.unique' => 'Такой регион уже есть.',
        ], ['newRegionName' => 'название региона']);

        $name = trim($this->newRegionName);
        $zone = trim($this->newRegionZone) !== '' ? Str::slug($this->newRegionZone) : Str::slug($name);

        GeoRegion::create(['name' => $name, 'zone' => $zone ?: Str::lower(Str::random(6))]);
        $this->reset(['newRegionName', 'newRegionZone']);
        $this->flush();
        $this->ok('Регион добавлен. Теперь можно добавлять в него города.');
    }

    public function render()
    {
        $s = trim($this->search);
        // Сначала регион по алфавиту, затем города региона по алфавиту
        $q = GeoCity::with('region')->select('geo_cities.*')
            ->join('geo_regions', 'geo_regions.id', '=', 'geo_cities.geo_region_id')
            ->when($this->regionFilter !== '', fn ($w) => $w->where('geo_cities.geo_region_id', $this->regionFilter))
            ->when($this->autoOnly, fn ($w) => $w->whereNotNull('geo_cities.auto_added_at'))
            ->when($s !== '', fn ($w) => $w->where('geo_cities.name', 'ilike', '%'.str_replace(['%', '_'], ['\%', '\_'], $s).'%'))
            ->orderBy('geo_regions.name')->orderBy('geo_cities.name');

        $grouped = fn ($q) => $q->selectRaw('city, region, country_iso, count(*) as n, max(updated_at) as last_at')
            ->groupBy('city', 'region', 'country_iso')->orderByDesc('n')->limit(50)->get();

        // Россия, но регион из ответа DaData не распознан в справочнике
        $missing = $grouped(\App\Models\IpCity::where('found', true)->whereNull('geo_city_id')
            ->where(fn ($w) => $w->whereNull('country_iso')->orWhere('country_iso', 'RU')));

        // Посетители из других стран: в справочник не добавляются, только учёт
        $foreign = $grouped(\App\Models\IpCity::where('found', true)->whereNotNull('country_iso')->where('country_iso', '!=', 'RU'));

        return view('livewire.admin.cities', ['cities' => $q->paginate(20), 'regions' => GeoRegion::orderBy('name')->get(),
            'missing' => $missing, 'foreign' => $foreign, 'autoCount' => GeoCity::whereNotNull('auto_added_at')->count()]);
    }
}
