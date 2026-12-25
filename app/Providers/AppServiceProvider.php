<?php

namespace App\Providers;

use App\Models\Conversation;
use App\Services\GeoService;
use App\Services\RobokassaService;
use App\Support\CurrentCity;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public const THEMES = [
        'mint' => 'Мятная',
        'cream' => 'Сливки и слива',
        'night' => 'Ночь',
    ];

    public function register(): void
    {
        $this->app->singleton(GeoService::class);
        $this->app->singleton(RobokassaService::class);
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale', 'ru'));

        // Тема и текущий город доступны во всех шаблонах
        View::composer('components.layouts.app', function ($view) {
            $theme = request()->cookie('theme');
            $view->with('theme', array_key_exists((string) $theme, self::THEMES) ? $theme : 'mint');
            $view->with('themes', self::THEMES);
            $view->with('currentCity', CurrentCity::get());

            $user = Auth::user();
            $view->with('favoriteIds', $user ? $user->favoriteIds() : []);
            $view->with('unread', $user ? Conversation::unreadCount($user->id) : 0);

            // preconnect к хранилищу картинок (S3 reg.ru / CDN), если оно на другом домене
            $mediaUrl = (string) config('filesystems.disks.'.config('media.disk').'.url');
            $host = parse_url($mediaUrl, PHP_URL_HOST);
            $view->with('mediaOrigin', $host && $host !== request()->getHost()
                ? parse_url($mediaUrl, PHP_URL_SCHEME).'://'.$host : null);
        });
    }
}
