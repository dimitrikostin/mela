<?php

namespace App\Http\Controllers;

use App\Models\GeoCity;
use App\Support\Geo;
use Illuminate\Http\Request;

class CityController extends Controller
{
    public function set(Request $request)
    {
        $data = $request->validate(['city_id' => 'required|ulid|exists:geo_cities,id']);

        $city = GeoCity::findOrFail($data['city_id']);

        if ($user = $request->user()) {
            $user->forceFill(['city_id' => $city->id])->save();
        }

        // Текущий визит: город, который посетитель указал сам
        if ($visitId = $request->session()->get('slj_visit.id')) {
            \App\Models\SiteVisit::whereKey($visitId)->update(['city_chosen' => $city->name]);
        }

        \App\Models\IpCity::bind($request->ip(), (string) $city->id);

        return redirect()->back(fallback: route('home'))->withCookie(cookie(Geo::COOKIE, (string) $city->id, 60 * 24 * 365));
    }
}
