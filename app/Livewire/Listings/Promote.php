<?php

namespace App\Livewire\Listings;

use App\Models\Listing;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Продвижение объявления')]
class Promote extends Component
{
    public Listing $listing;

    public string $package = 'top';

    public function mount(Listing $listing): void
    {
        abort_unless($listing->user_id === Auth::id(), 403);
        $this->listing = $listing->load('cover', 'city');
    }

    public function pay()
    {
        $packages = config('promotions');
        abort_unless(isset($packages[$this->package]), 422);

        $payment = Payment::create([
            'user_id' => Auth::id(),
            'listing_id' => $this->listing->id,
            'package' => $this->package,
            'amount' => $packages[$this->package]['price'],
            'status' => 'pending',
        ]);

        // Обычный редирект (не navigate): страница с POST-формой на Robokassa
        return $this->redirectRoute('payments.pay', $payment);
    }

    public function render()
    {
        return view('livewire.listings.promote', ['packages' => config('promotions')]);
    }
}
