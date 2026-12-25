<?php

namespace App\Livewire;

use App\Models\City;
use App\Services\GeoService;
use App\Support\CurrentCity;
use Livewire\Component;

/**
 * Город в шапке:
 *  - подсказка «Ваш город — Краснодар?» (если город не подтверждён);
 *  - если DaData вернула location: null — «Ваш город — Москва?»;
 *  - модалка выбора: популярные города, поиск по БД и подсказки DaData.
 */
class CityPicker extends Component
{
    public bool $open = false;

    public string $search = '';

    public function confirm(): void
    {
        if ($city = CurrentCity::get()) {
            CurrentCity::confirm($city);
        }
    }

    public function openPicker(): void
    {
        $this->open = true;
        $this->search = '';
    }

    public function choose(int $id): void
    {
        $city = City::findOrFail($id);
        CurrentCity::confirm($city);
        $this->open = false;
        $this->js('window.location.reload()');
    }

    /** Выбор из подсказок DaData — города может ещё не быть в БД */
    public function chooseSuggestion(int $index): void
    {
        $geo = app(GeoService::class);
        $item = $geo->suggestCities($this->search)[$index] ?? null;
        if (! $item) {
            return;
        }

        $city = $geo->findOrCreate(collect($item)->only(['name', 'region', 'fias_id', 'kladr_id', 'lat', 'lng'])->all());
        $this->choose($city->id);
    }

    public function render()
    {
        $geo = app(GeoService::class);
        $term = trim($this->search);
        $local = collect();
        $suggestions = [];

        if (mb_strlen($term) >= 2) {
            $local = City::query()
                ->whereRaw('lower(name) like ?', [mb_strtolower($term).'%'])
                ->orderByDesc('is_popular')->orderBy('name')
                ->limit(8)->get();

            if ($local->count() < 5) {
                $known = $local->pluck('fias_id')->filter()->all();
                $suggestions = array_filter(
                    $geo->suggestCities($term),
                    fn ($s) => ! in_array($s['fias_id'], $known, true)
                );
            }
        }

        return view('livewire.city-picker', [
            'city' => CurrentCity::get(),
            'confirmed' => CurrentCity::isConfirmed(),
            'detected' => CurrentCity::wasDetected(),
            'popular' => City::popular(),
            'local' => $local,
            'suggestions' => $suggestions,
        ]);
    }
}
