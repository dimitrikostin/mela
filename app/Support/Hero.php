<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Изображение в шапке (главная и разделы вакансий, услуг, заявок). Источник по порядку:
 * HERO_IMAGE_URL в .env → ссылка из админки (Оформление) → файл, загруженный в админке.
 */
class Hero
{
    public const MODES = ['cover' => 'Растянуть на всю шапку', 'tile' => 'Плитка (повторять)', 'blur' => 'По размеру, края размыты'];

    public static function url(): ?string
    {
        // 1) ссылка из .env (одинаковая для dev и боевого) — важнее настроек админки, если она корректна
        if (($url = trim((string) config('slonj.hero.url'))) && ($safe = self::safe($url))) {
            return $safe;
        }

        if (SiteSettings::get('hero_on') !== '1') {
            return null;
        }

        // 2) ссылка из админки, 3) файл, загруженный в админке
        if ($url = trim((string) SiteSettings::get('hero_url'))) {
            return self::safe($url);
        }

        $path = SiteSettings::get('hero_image');

        return $path ? Storage::disk(config('slonj.media.disk'))->url($path) : null;
    }

    /**
     * Адрес попадает в style=url(...): только http(s). Пробелы, кавычки, скобки и обратные слэши
     * (например, «hero (1).jpg») кодируются, а не отбрасывают ссылку.
     */
    public static function safe(string $url): ?string
    {
        $url = trim($url, " \t\n\r\0\x0B\"'");

        if (! preg_match('#^https?://[^/\s]+#i', $url)) {
            return null;
        }

        return strtr($url, [' ' => '%20', '"' => '%22', "'" => '%27', '(' => '%28', ')' => '%29', '<' => '%3C', '>' => '%3E', '\\' => '%5C', "\n" => '', "\r" => '', "\t" => '']);
    }

    /** Откуда сейчас берётся изображение: env | url | file | null. */
    public static function source(): ?string
    {
        return match (true) {
            self::safe((string) config('slonj.hero.url')) !== null => 'env',
            SiteSettings::get('hero_on') !== '1' => null,
            trim((string) SiteSettings::get('hero_url')) !== '' => 'url',
            (bool) SiteSettings::get('hero_image') => 'file',
            default => null,
        };
    }

    public static function mode(): string
    {
        $m = (string) ((self::source() === 'env' ? config('slonj.hero.mode') : null) ?: SiteSettings::get('hero_mode', 'cover'));

        return isset(self::MODES[$m]) ? $m : 'cover';
    }

    /** Насколько шапка закрыта цветом темы, % (картинка видна всегда: не меньше 30 и не больше 90). */
    public static function overlay(): int
    {
        return max(30, min(90, (int) ((self::source() === 'env' ? config('slonj.hero.overlay') : null) ?: SiteSettings::get('hero_overlay', 70))));
    }
}
