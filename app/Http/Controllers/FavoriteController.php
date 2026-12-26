<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\Listing;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function toggle(Request $request)
    {
        $d = $request->validate(['type' => 'required|in:listing', 'id' => 'required|string|size:26']);
        $model = Favorite::TYPES[$d['type']];
        abort_unless($model::whereKey($d['id'])->exists(), 404);

        $row = Favorite::where(['user_id' => $request->user()->id, 'type' => $d['type'], 'item_id' => $d['id']]);

        if ($row->exists()) {
            $row->delete();
            $on = false;
        } else {
            if (Favorite::where('user_id', $request->user()->id)->count() >= 500) {
                return response()->json(['message' => 'В избранном не может быть больше 500 объявлений.'], 422);
            }

            Favorite::create(['user_id' => $request->user()->id, 'type' => $d['type'], 'item_id' => $d['id']]);
            $on = true;
        }

        return response()->json(['on' => $on]);
    }

    public function index(Request $request)
    {
        $favs = Favorite::where('user_id', $request->user()->id)->latest('id')->get()->groupBy('type');
        $ids = isset($favs['listing']) ? $favs['listing']->pluck('item_id') : collect();

        return view('favorites', [
            'items' => Listing::with(['photos', 'city', 'company', 'category'])->visible()->whereIn('id', $ids)->get(),
        ]);
    }
}
