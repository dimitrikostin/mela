<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\GeoCity;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function index()
    {
        $blogPosts = Cache::remember('home.blog3', 300, fn () => \App\Models\BlogPost::published()->with('category')
            ->orderByDesc('published_at')->limit(3)->get());

        return view('home', [
            'blogPosts' => $blogPosts,
            'tree' => Category::tree(),
            'fresh' => Listing::visible()->with(['photos', 'city', 'company', 'category'])->orderByDesc('published_at')->limit(12)->get(),
            'cities' => GeoCity::whereIn('id', Listing::visible()->select('geo_city_id')->whereNotNull('geo_city_id'))->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    /** Поиск с главной: раздел — в адрес каталога, остальное — в параметры. */
    public function search(Request $request)
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:80',
            'section' => 'nullable|string|max:140',
            'city' => 'nullable|string|max:140',
        ]);
        $section = ! empty($data['section']) && Category::whereNull('parent_id')->where('slug', $data['section'])->exists() ? $data['section'] : null;

        return redirect()->route('catalog', array_filter(['section' => $section, 'q' => $data['q'] ?? null, 'city' => $data['city'] ?? null]));
    }
}
