<?php

namespace App\Support;

/**
 * Ссылки для пользователей всегда ведут на основной сайт (APP_URL). Если уведомление создано в админке на отдельном
 * домене (ADMIN_HOST), route() даёт адрес домена админки — пользователя там разлогинивает и отправляет на главную.
 */
class PublicUrl
{
    public static function fix(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return $url;
        }

        $base = rtrim((string) config('app.url'), '/');
        $host = parse_url($url, PHP_URL_HOST);
        // Домен админки задаётся в .env (ADMIN_HOST) или в админке («Вход в админку») — берём так же, как AdminGate
        $admin = SiteSettings::adminHost();

        // Меняем только адреса домена админки; внешние ссылки и относительные пути не трогаем
        if ($base === '' || ! $host || $admin === '' || strcasecmp($host, $admin) !== 0) {
            return $url;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);
        $frag = parse_url($url, PHP_URL_FRAGMENT);

        return $base.($path !== '' ? $path : '/').($query ? '?'.$query : '').($frag ? '#'.$frag : '');
    }

    /** Адрес основного сайта (APP_URL) с путём — для ссылок, которые копируют в админке и отдают наружу. */
    public static function to(string $path = '/'): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }
}
