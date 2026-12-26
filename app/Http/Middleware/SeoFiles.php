<?php

namespace App\Http\Middleware;

use App\Support\Seo;
use App\Support\Sitemap;
use Closure;
use Illuminate\Http\Request;

/**
 * robots.txt и sitemap.xml (раньше всех ворот: их читают боты на любом домене, в том числе в тестовом режиме),
 * и заголовок X-Robots-Tag: noindex на всём, что нельзя индексировать (dev, админка, тестовый режим).
 */
class SeoFiles
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            if ($request->is('robots.txt')) {
                return response($this->robots($request), 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
            }

            if ($request->is('sitemap.xml')) {
                abort_unless(Seo::indexableHost($request), 404);

                return response(Sitemap::xml(), 200, ['Content-Type' => 'application/xml; charset=utf-8', 'Cache-Control' => 'public, max-age=1800']);
            }
        }

        $response = $next($request);

        if (! Seo::indexableHost($request) && ! $response->headers->has('X-Robots-Tag')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    private function robots(Request $request): string
    {
        if (! Seo::indexableHost($request)) {
            return "User-agent: *\nDisallow: /\n";
        }

        $disallow = ['/admin', '/cabinet', '/me', '/login', '/logout', '/register', '/forgot-password', '/reset-password', '/two-factor', '/email',
            '/account', '/favorites', '/mailing', '/search', '/payments', '/livewire', '/nav', '/_lt', '/_v', '/vacancies/*/go', '/support', '/error-report'];
        $lines = ['User-agent: *'];
        foreach ($disallow as $p) {
            $lines[] = 'Disallow: '.$p;
        }
        $lines[] = 'Allow: /';
        $lines[] = '';
        // Яндекс: эти параметры не меняют содержание страницы — склеиваем дубли
        $lines[] = 'User-agent: Yandex';
        foreach ($disallow as $p) {
            $lines[] = 'Disallow: '.$p;
        }
        $lines[] = 'Allow: /';
        $lines[] = 'Clean-param: utm_source&utm_medium&utm_campaign&utm_content&utm_term&pid&yclid&gclid&fbclid&sort';
        $lines[] = '';
        $lines[] = 'Sitemap: '.Seo::base().'/sitemap.xml';

        return implode("\n", $lines)."\n";
    }
}
