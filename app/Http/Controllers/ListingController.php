<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Listing;
use App\Support\Seo;
use Illuminate\Http\Request;

/** Каталог объявлений, страница объявления, поиск по номеру. */
class ListingController extends Controller
{
    public function catalog(?string $section = null, ?string $sub = null)
    {
        $root = $section ? Category::whereNull('parent_id')->where('slug', $section)->where('is_active', true)->firstOrFail() : null;
        $child = $sub ? Category::where('parent_id', $root?->id)->where('slug', $sub)->where('is_active', true)->firstOrFail() : null;
        $cat = $child ?? $root;

        $title = $cat ? $cat->name : 'Все объявления';
        Seo::set([
            'title' => $cat ? $cat->name.' — объявления' : null,
            'description' => $cat ? 'Объявления в разделе «'.$cat->name.'»: цены, фото, связь с продавцом в чате.' : null,
            'noindex' => count(request()->query()) > 0,
        ]);
        if (! $cat) {
            Seo::page('catalog');
            if (count(request()->query()) > 0) {
                Seo::set(['noindex' => true]);
            }
        }

        return view('listings.catalog', ['title' => $title, 'section' => $root?->slug ?? '', 'sub' => $child?->slug ?? '']);
    }

    public function find(Request $request)
    {
        $n = (int) preg_replace('/\D+/', '', (string) $request->query('n', ''));
        $l = $n > 0 ? Listing::visible()->where('number', $n)->first() : null;

        return $l ? redirect($l->url())
            : redirect()->route('catalog')->with('error', $n > 0 ? 'Объявление №'.$n.' не найдено или снято.' : 'Введите номер объявления — он указан на карточке, например №250937.');
    }

    public function show(int $number)
    {
        $l = Listing::with(['photos', 'city', 'company', 'user', 'category.parent'])->where('number', $number)->firstOrFail();

        $u = auth()->user();
        $own = $u && ($u->id === $l->user_id || $u->isAdmin());
        $visible = $l->status === 'published' && (! $l->expires_at || $l->expires_at->isFuture());
        abort_unless($visible || $own, 404);

        if ($visible && ! $own) {
            Listing::whereKey($l->id)->increment('views');
        }

        $similar = Listing::with(['photos', 'city', 'company', 'category'])->visible()
            ->where('id', '!=', $l->id)->where('category_id', $l->category_id)
            ->orderByRaw('geo_city_id = ? desc', [$l->geo_city_id])->orderByDesc('published_at')->limit(4)->get();

        Seo::set([
            'title' => $l->title.' — '.$l->priceText().($l->city ? ', '.$l->city->name : ''),
            'description' => Seo::text($l->title.'. '.$l->priceText().'. '.$l->description, 200),
            'image' => $l->photos->first()?->url(),
            'og_type' => 'article',
            'noindex' => ! $visible,
        ]);

        return view('listings.show', ['l' => $l, 'similar' => $similar, 'own' => $own]);
    }
}
