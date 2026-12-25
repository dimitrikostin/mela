<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Listing;
use App\Support\CurrentCity;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Объявления — купить и продать')]
class Home extends Component
{
    public function render()
    {
        $cityId = CurrentCity::id();

        $vip = Cache::remember('home:vip', now()->addMinutes(5), fn () => Listing::active()->vip()->forCards()
            ->inRandomOrder()->limit(8)->get());

        $fresh = Listing::active()->forCards()
            ->when($cityId, fn ($q) => $q->where('city_id', $cityId))
            ->ranked()->limit(20)->get();

        // Если в городе мало объявлений — добираем по всей стране
        if ($fresh->count() < 8) {
            $fresh = $fresh->concat(Listing::active()->forCards()
                ->whereNotIn('listings.id', $fresh->pluck('id'))
                ->ranked()->limit(20 - $fresh->count())->get());
        }

        return view('livewire.home', [
            'categories' => Category::tree(),
            'counts' => Category::counts(),
            'vip' => $vip,
            'fresh' => $fresh,
            'city' => CurrentCity::get(),
        ]);
    }
}
