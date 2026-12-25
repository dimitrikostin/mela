<?php

namespace App\Livewire\Listings;

use App\Livewire\Concerns\WithCustomPagination;
use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use App\Models\SavedSearch;
use App\Support\CurrentCity;
use App\Support\ListingFilters;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    use WithCustomPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $category = '';

    /** '' — мой город, 'all' — вся страна, slug — конкретный город */
    #[Url(except: '')]
    public string $where = '';

    #[Url(except: 'new')]
    public string $sort = 'new';

    #[Url(except: '')]
    public string $min = '';

    #[Url(except: '')]
    public string $max = '';

    #[Url(except: '')]
    public string $condition = '';

    #[Url(except: false)]
    public bool $photo = false;

    #[Url(except: false)]
    public bool $delivery = false;

    /** grid | list — вид выдачи, как переключатель на Kufar */
    #[Url(as: 'view', except: 'grid')]
    public string $display = 'grid';

    public bool $saved = false;

    public function updated($property): void
    {
        if (! in_array($property, ['display', 'saved'], true)) {
            $this->resetPage();
            $this->saved = false;
        }
    }

    public function setCategory(string $slug): void
    {
        $this->category = $slug;
        $this->updated('category');
    }

    public function resetFilters(): void
    {
        $this->reset(['min', 'max', 'condition', 'photo', 'delivery', 'sort']);
        $this->updated('filters');
    }

    public function saveSearch()
    {
        if (! Auth::check()) {
            return $this->redirectRoute('login');
        }

        $params = $this->params();
        // «Мой город» фиксируем конкретным городом, чтобы поиск не «переезжал»
        if ($params['where'] === '' && ($city = CurrentCity::get())) {
            $params['where'] = $city->slug;
        }
        $params = ListingFilters::compact($params);
        unset($params['sort']);

        SavedSearch::firstOrCreate(
            ['user_id' => Auth::id(), 'name' => $this->describe()],
            ['params' => $params, 'last_seen_at' => now()]
        );

        $this->saved = true;
    }

    private function params(): array
    {
        return [
            'q' => $this->q, 'category' => $this->category, 'where' => $this->where, 'min' => $this->min,
            'max' => $this->max, 'condition' => $this->condition, 'photo' => $this->photo,
            'delivery' => $this->delivery, 'sort' => $this->sort,
        ];
    }

    private function describe(): string
    {
        $cat = $this->category ? Category::findBySlugCached($this->category)?->name : null;
        $city = $this->locationCity()?->name ?? 'Вся Россия';
        $parts = array_filter([$this->q ? '«'.$this->q.'»' : null, $cat, $city]);
        if (is_numeric($this->max)) {
            $parts[] = 'до '.number_format((float) $this->max, 0, ',', ' ').' ₽';
        }

        return Str::limit(implode(' · ', $parts) ?: 'Все объявления', 150);
    }

    private function locationCity(): ?City
    {
        return match ($this->where) {
            'all' => null,
            '' => CurrentCity::get(),
            default => City::where('slug', $this->where)->first(),
        };
    }

    public function render()
    {
        $cat = $this->category ? Category::findBySlugCached($this->category) : null;
        $query = ListingFilters::apply(Listing::active()->forCards(), $this->params(), CurrentCity::id());
        ListingFilters::sort($query, $this->sort);

        $root = $cat?->parent_id ? Category::tree()->firstWhere('id', $cat->parent_id) : $cat;

        return view('livewire.listings.index', [
            // simplePaginate не делает COUNT(*) по всей выборке — заметно быстрее на больших таблицах
            'listings' => $query->simplePaginate(30),
            'current' => $cat,
            'root' => $root,
            'tree' => Category::tree(),
            'city' => $this->locationCity(),
            'myCity' => CurrentCity::get(),
        ])->title($cat ? $cat->name : ($this->q ? 'Поиск: '.$this->q : 'Все объявления'));
    }
}
