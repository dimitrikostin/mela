<?php

namespace App\Http\Controllers;

use App\Support\ComingSoonPalettes;
use App\Support\SiteSettings;
use Illuminate\Http\Request;

/** Предпросмотр страницы-заглушки для администратора (в рамке на странице настроек). */
class ComingSoonPreviewController extends Controller
{
    public function __invoke(Request $request)
    {
        $slug = (string) $request->query('p', ComingSoonPalettes::DEFAULT);
        $custom = null;

        if ($slug === 'custom') {
            $custom = [];
            foreach (array_keys(ComingSoonPalettes::KEYS) as $i => $k) {
                $custom[$k] = '#'.ltrim((string) (explode(',', (string) $request->query('c', ''))[$i] ?? ''), '#');
            }
        } elseif (! isset(ComingSoonPalettes::all()[$slug])) {
            $slug = ComingSoonPalettes::DEFAULT;
        }

        return response()->view('coming-soon', [
            'launch' => SiteSettings::get('coming_soon_launch'),
            'paletteCss' => ComingSoonPalettes::css($slug, $custom),
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
