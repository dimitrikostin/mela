<?php

namespace App\Livewire\Listings;

use App\Models\Conversation;
use App\Models\Listing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class Show extends Component
{
    public Listing $listing;

    public bool $phoneShown = false;

    public function mount(Listing $listing, ?string $slug = null)
    {
        $isOwner = Auth::id() === $listing->user_id;
        abort_if($listing->status !== 'active' && ! $isOwner, 404);

        $this->listing = $listing;

        if ($slug !== $listing->slug) {
            return $this->redirect($listing->url());
        }

        // Один просмотр на сессию (без лишних UPDATE на каждый F5)
        if (! $isOwner && Cache::add('viewed:'.$listing->id.':'.session()->getId(), 1, now()->addHours(6))) {
            $listing->increment('views');
        }

        $this->listing = $listing->load([
            'images' => fn ($q) => $q->where('status', 'ready'),
            'city', 'category.parent', 'user:id,name,created_at',
        ]);
    }

    public function showPhone(): void
    {
        $this->phoneShown = true;
    }

    /** «Написать продавцу» — создаёт (или открывает) диалог по объявлению */
    public function contact()
    {
        if (! Auth::check()) {
            session(['url.intended' => $this->listing->url()]);

            return $this->redirectRoute('login');
        }
        if (Auth::id() === $this->listing->user_id) {
            return $this->redirectRoute('messages');
        }

        $conversation = Conversation::firstOrCreate(
            ['listing_id' => $this->listing->id, 'buyer_id' => Auth::id()],
            ['seller_id' => $this->listing->user_id]
        );

        return $this->redirectRoute('messages', ['conversation' => $conversation->id]);
    }

    public function render()
    {
        $similar = Cache::remember('similar:'.$this->listing->id, now()->addMinutes(15), fn () => Listing::active()->forCards()
            ->where('category_id', $this->listing->category_id)
            ->where('listings.id', '!=', $this->listing->id)
            ->orderByRaw('CASE WHEN city_id = ? THEN 0 ELSE 1 END', [$this->listing->city_id])
            ->ranked()->limit(10)->get());

        return view('livewire.listings.show', [
            'similar' => $similar,
            'sellerCount' => $this->listing->user->listings()->active()->count(),
        ])->title($this->listing->title.' — '.$this->listing->priceLabel());
    }
}
