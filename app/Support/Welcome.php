<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Приветственное окно на главной странице при первом визите. Включается и настраивается в админке; пока выключено, на сайте его нет. */
class Welcome
{
    public const COOKIE = 'slj_welcome';

    public static function on(): bool
    {
        return SiteSettings::get('welcome_on') === '1';
    }

    public static function title(): string
    {
        return (string) SiteSettings::get('welcome_title', '');
    }

    public static function text(): string
    {
        return (string) SiteSettings::get('welcome_text', '');
    }

    public static function buttonText(): string
    {
        return (string) SiteSettings::get('welcome_btn_text', '');
    }

    public static function buttonUrl(): string
    {
        return (string) SiteSettings::get('welcome_btn_url', '');
    }

    public static function imageUrl(): ?string
    {
        $path = SiteSettings::get('welcome_image');

        return $path ? Storage::disk(config('slonj.media.disk'))->url($path) : null;
    }

    /** Версия окна: если её изменить, окно снова покажется тем, кто уже закрывал прежнее. */
    public static function version(): string
    {
        return (string) SiteSettings::get('welcome_ver', '1');
    }

    /** Показывать ли окно этому посетителю: включено, есть что показать, гость, ещё не закрывал. Администратору — по ?welcome=preview. */
    public static function shouldShow(Request $request): bool
    {
        if ($request->query('welcome') === 'preview' && $request->user()?->isAdmin()) {
            return self::title() !== '' || self::text() !== '' || self::imageUrl() !== null;
        }

        if (! self::on() || $request->user() || (self::title() === '' && self::text() === '' && self::imageUrl() === null)) {
            return false;
        }

        return $request->cookie(self::COOKIE) !== self::version();
    }
}
