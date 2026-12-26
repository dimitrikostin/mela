<?php

namespace App\Livewire\Board;

use App\Livewire\Concerns\UsesPager;
use App\Models\Category;
use App\Models\GeoCity;
use App\Models\Listing;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Каталог объявлений: раздел и подкатегория в адресе страницы, остальные фильтры — в параметрах. */
class Catalog extends Component
{
    use UsesPager;

    public string $section = '';

    public string $sub = '';

    #[Url(except: '')]
    public string $city = '';

    #[Url(except: '')]
    public string $condition = '';

    #[Url(except: false)]
    public bool $delivery = false;

    #[Url(except: false)]
    public bool $photo = false;

    #[Url(except: '')]
    public string $price_from = '';

    #[Url(except: '')]
    public string $price_to = '';

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: 'new')]
    public string $sort = 'new';

    #[Url(except: 'grid')]
    public string $view = 'grid';

    public function mount(string $section = '', string $sub = ''): void
    {
        $this->section = $section;
        $this->sub = $sub;
    }

    public function updated($name): void
    {
        if ($name !== 'view') {
            $this->resetPage();
        }
    }

    /** Смена раздела или подкатегории — переход на её адрес с текущими фильтрами. */
    public function goCategory(string $section, string $sub = '')
    {
        $params = array_filter(['city' => $this->city, 'condition' => $this->condition, 'q' => $this->q, 'price_from' => $this->price_from, 'price_to' => $this->price_to,
            'delivery' => $this->delivery ? 1 : null, 'photo' => $this->photo ? 1 : null, 'sort' => $this->sort !== 'new' ? $this->sort : null, 'view' => $this->view !== 'grid' ? $this->view : null]);

        return $this->redirect(route('catalog', array_values(array_filter([$section, $sub]))).($params ? '?'.http_build_query($params) : ''), navigate: false);
    }

    public function resetFilters(): void
    {
        $this->reset(['city', 'condition', 'delivery', 'photo', 'price_from', 'price_to', 'q', 'sort']);
        $this->resetPage();
    }

    private function num(string $v): ?int
    {
        $v = preg_replace('/\D+/', '', $v);

        return $v === '' ? null : (int) $v;
    }

    public function render()
    {
        $tree = Category::tree();
        $root = $this->section !== '' ? $tree->firstWhere('slug', $this->section) : null;
        $child = $root && $this->sub !== '' ? $root->children->firstWhere('slug', $this->sub) : null;
        $cat = $child ?? $root;

        $base = Listing::query()->visible()->when($cat, fn ($q) => $q->whereIn('category_id', $cat->selfAndChildIds()));
        $q = (clone $base)->with(['photos', 'city', 'company', 'category']);

        $cityModel = $this->city !== '' ? GeoCity::where('slug', $this->city)->first() : null;
        if ($cityModel) {
            $q->where('geo_city_id', $cityModel->id);
        }
        if (isset(config('mela.conditions')[$this->condition])) {
            $q->where('condition', $this->condition);
        }
        if ($this->delivery) {
            $q->where('delivery', true);
        }
        if ($this->photo) {
            $q->whereHas('photos');
        }
        if (($v = $this->num($this->price_from)) !== null) {
            $q->where('price', '>=', $v);
        }
        if (($v = $this->num($this->price_to)) !== null && $v > 0) {
            $q->where('price', '<=', $v);
        }
        if (($s = trim($this->q)) !== '') {
            if (preg_match('/^№?\s*(\d{6,})$/u', $s, $m)) {
                $q->where('number', (int) $m[1]);
            } else {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_substr($s, 0, 80)).'%';
                $q->where(fn ($w) => $w->where('title', 'ilike', $like)->orWhere('description', 'ilike', $like));
            }
        }
        match ($this->sort) {
            'cheap' => $q->orderByRaw('price asc nulls last'),
            'expensive' => $q->orderByRaw('price desc nulls last'),
            default => $q->orderByDesc('published_at'),
        };

        return view('livewire.board.catalog', [
            'tree' => $tree,
            'root' => $root,
            'child' => $child,
            'items' => $q->paginate((int) config('mela.per_page', 24)),
            'cities' => GeoCity::whereIn('id', (clone $base)->select('geo_city_id')->whereNotNull('geo_city_id'))->orderBy('name')->get(['id', 'name', 'slug']),
            'cityModel' => $cityModel,
        ]);
    }
}
