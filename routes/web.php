<?php

use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\RobokassaController;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Favorites;
use App\Livewire\Home;
use App\Livewire\Listings\Form as ListingForm;
use App\Livewire\Listings\Index as ListingIndex;
use App\Livewire\Listings\Mine as MyListings;
use App\Livewire\Listings\Promote;
use App\Livewire\Listings\Show as ListingShow;
use App\Livewire\Messages\Inbox;
use App\Livewire\SavedSearches;
use App\Livewire\Users\Show as UserShow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');
Route::get('/search', ListingIndex::class)->name('listings.index');
Route::get('/u/{user}', UserShow::class)->whereNumber('user')->name('users.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});

Route::middleware('auth')->group(function () {
    Route::get('/post', ListingForm::class)->name('listings.create');
    Route::get('/ad/{listing}/edit', ListingForm::class)->whereNumber('listing')->name('listings.edit');
    Route::get('/ad/{listing}/promote', Promote::class)->whereNumber('listing')->name('listings.promote');
    Route::get('/my', MyListings::class)->name('listings.mine');
    Route::get('/favorites', Favorites::class)->name('favorites');
    Route::post('/favorites/{listing}', [FavoriteController::class, 'toggle'])->whereNumber('listing')
        ->middleware('throttle:60,1')->name('favorites.toggle');
    Route::get('/messages/{conversation?}', Inbox::class)->whereNumber('conversation')->name('messages');
    Route::get('/searches', SavedSearches::class)->name('searches');

    Route::get('/payments/{payment}/pay', [RobokassaController::class, 'redirect'])->name('payments.pay');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    })->name('logout');
});

// Карточка объявления — после /ad/{id}/edit и /ad/{id}/promote, чтобы не перехватывать их
Route::get('/ad/{listing}/{slug?}', ListingShow::class)->whereNumber('listing')->name('listings.show');

// Robokassa (CSRF отключён в bootstrap/app.php)
Route::match(['get', 'post'], '/payments/robokassa/result', [RobokassaController::class, 'result'])->name('robokassa.result');
Route::match(['get', 'post'], '/payments/robokassa/success', [RobokassaController::class, 'success'])->name('robokassa.success');
Route::match(['get', 'post'], '/payments/robokassa/fail', [RobokassaController::class, 'fail'])->name('robokassa.fail');
