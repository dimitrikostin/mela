<?php

namespace App\Livewire\Listings;

use App\Livewire\Concerns\WithCustomPagination;
use App\Models\Listing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Мои объявления')]
class Mine extends Component
{
    use WithCustomPagination;

    #[Url(except: 'active')]
    public string $tab = 'active';

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['active', 'archived'], true) ? $tab : 'active';
        $this->resetPage();
    }

    private function own(int $id): Listing
    {
        return Listing::where('user_id', Auth::id())->findOrFail($id);
    }

    public function archive(int $id): void
    {
        $this->own($id)->update(['status' => 'archived']);
        Cache::forget('categories:counts');
    }

    public function activate(int $id): void
    {
        $this->own($id)->update(['status' => 'active', 'bumped_at' => now()]);
        Cache::forget('categories:counts');
    }

    public function delete(int $id): void
    {
        $listing = $this->own($id);
        $listing->delete(); // фото и файлы в хранилище удаляются в Listing::deleting
        Cache::forget('categories:counts');
    }

    public function render()
    {
        $base = Listing::where('user_id', Auth::id());

        return view('livewire.listings.mine', [
            'listings' => (clone $base)->where('status', $this->tab)
                ->with(['cover', 'city:id,name'])->withCount(['favoritedBy', 'images'])
                ->latest('bumped_at')->paginate(20),
            'activeCount' => (clone $base)->where('status', 'active')->count(),
            'archivedCount' => (clone $base)->where('status', 'archived')->count(),
            'payments' => Auth::user()->payments()->with('listing')->latest()->limit(10)->get(),
        ]);
    }
}
