<?php

namespace App\Livewire\Listings;

use App\Jobs\ProcessListingImage;
use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Support\CurrentCity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Создание и редактирование объявления */
class Form extends Component
{
    use WithFileUploads;

    public ?Listing $listing = null;

    public string $title = '';

    public string $description = '';

    public ?int $rootCategoryId = null;

    public ?int $categoryId = null;

    public ?int $cityId = null;

    public string $price = '';

    public string $priceType = 'fixed'; // fixed | negotiable | free

    public string $condition = '';

    public string $phone = '';

    public bool $delivery = false;

    /** @var array<\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $photos = [];

    public array $removeImageIds = [];

    public function mount(?Listing $listing = null): void
    {
        if ($listing?->exists) {
            abort_unless($listing->user_id === Auth::id(), 403);
            $this->listing = $listing;
            $this->title = $listing->title;
            $this->description = $listing->description;
            $this->condition = (string) $listing->condition;
            $this->phone = (string) $listing->phone;
            $this->delivery = (bool) $listing->delivery;
            $this->categoryId = $listing->category_id;
            $this->rootCategoryId = $listing->category->parent_id ?? $listing->category_id;
            $this->cityId = $listing->city_id;
            $this->priceType = $listing->price === null ? 'negotiable' : ((float) $listing->price === 0.0 ? 'free' : 'fixed');
            $this->price = $this->priceType === 'fixed' ? (string) (int) $listing->price : '';
        } else {
            $this->cityId = CurrentCity::id();
            $this->phone = (string) Auth::user()->phone;
        }
    }

    public function updatedRootCategoryId(): void
    {
        $this->categoryId = null;
    }

    public function removePhoto(int $index): void
    {
        array_splice($this->photos, $index, 1);
    }

    public function toggleRemoveImage(int $id): void
    {
        $this->removeImageIds = in_array($id, $this->removeImageIds, true)
            ? array_values(array_diff($this->removeImageIds, [$id]))
            : [...$this->removeImageIds, $id];
    }

    protected function rules(): array
    {
        $existing = $this->listing ? $this->listing->images()->count() - count($this->removeImageIds) : 0;

        return [
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'rootCategoryId' => ['required', 'exists:categories,id'],
            'categoryId' => ['required', Rule::exists('categories', 'id')->where('parent_id', $this->rootCategoryId)],
            'cityId' => ['required', 'exists:cities,id'],
            'priceType' => ['required', 'in:fixed,negotiable,free'],
            'price' => ['required_if:priceType,fixed', 'nullable', 'numeric', 'min:1', 'max:999999999'],
            'condition' => ['nullable', 'in:new,used'],
            'phone' => ['required', 'string', 'regex:/^[\d\s\+\-\(\)]{6,20}$/'],
            'delivery' => ['boolean'],
            'photos' => ['array', 'max:'.max(0, config('media.max_photos') - $existing)],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('media.max_upload_kb')],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'title' => 'заголовок', 'description' => 'описание', 'rootCategoryId' => 'категория',
            'categoryId' => 'подкатегория', 'cityId' => 'город', 'price' => 'цена',
            'phone' => 'телефон', 'photos' => 'фото', 'photos.*' => 'фото',
        ];
    }

    public function save()
    {
        $data = $this->validate();

        $listing = DB::transaction(function () use ($data) {
            $attrs = [
                'title' => $data['title'],
                'description' => $data['description'],
                'category_id' => $data['categoryId'],
                'city_id' => $data['cityId'],
                'price' => match ($data['priceType']) {
                    'fixed' => $data['price'],
                    'free' => 0,
                    default => null,
                },
                'condition' => $data['condition'] ?: null,
                'phone' => $data['phone'],
                'delivery' => $data['delivery'],
            ];

            $listing = $this->listing ?? new Listing(['user_id' => Auth::id(), 'status' => 'active', 'bumped_at' => now()]);
            $listing->fill($attrs)->save();

            if ($this->removeImageIds) {
                $listing->images()->whereIn('id', $this->removeImageIds)->get()->each->delete();
            }

            // Сырые файлы → media-raw (локальный диск), дальше очередь ужимает их в WebP и кладёт в MEDIA_DISK
            $pos = (int) $listing->images()->max('position');
            foreach ($this->photos as $photo) {
                $ulid = strtolower((string) Str::ulid());
                $raw = $photo->storeAs(config('media.raw_dir'), $ulid.'.'.$photo->getClientOriginalExtension(), config('media.raw_disk'));

                $image = ListingImage::create([
                    'listing_id' => $listing->id,
                    'base' => "listings/{$listing->id}/{$ulid}",
                    'status' => 'pending',
                    'position' => ++$pos,
                ]);

                ProcessListingImage::dispatch($image, $raw)->afterCommit();
            }

            if (! Auth::user()->phone) {
                Auth::user()->update(['phone' => $data['phone']]);
            }

            return $listing;
        });

        Cache::forget('categories:counts');
        Cache::forget('similar:'.$listing->id);
        session()->flash('status', $this->listing ? 'Объявление обновлено.' : 'Объявление опубликовано!');

        return $this->redirect($listing->url());
    }

    public function render()
    {
        $tree = Category::tree();

        return view('livewire.listings.form', [
            'tree' => $tree,
            'children' => $this->rootCategoryId ? ($tree->firstWhere('id', $this->rootCategoryId)?->children ?? collect()) : collect(),
            'cities' => City::popular()->when(
                $this->cityId && ! City::popular()->contains('id', $this->cityId),
                fn ($c) => $c->prepend(City::find($this->cityId))
            ),
            'existingImages' => $this->listing?->images ?? collect(),
        ])->title($this->listing ? 'Редактирование объявления' : 'Подать объявление');
    }
}
