<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Избранное — один крошечный JSON-эндпоинт вместо Livewire-компонента на каждой карточке.
 * На фронте: Alpine.store('favs') в layouts/app.blade.php.
 */
class FavoriteController extends Controller
{
    public function toggle(Request $request, Listing $listing): JsonResponse
    {
        $result = $request->user()->favorites()->toggle($listing->id);

        return response()->json(['active' => ! empty($result['attached'])]);
    }
}
