<?php

namespace App\Http\Controllers;

use App\Support\NavBadges;
use Illuminate\Http\Request;

class NavBadgesController extends Controller
{
    public function __invoke(Request $request)
    {
        return response()->json(NavBadges::polled($request->user(), in_array($request->query('scope'), ['admin', 'me', 'cabinet'], true) ? $request->query('scope') : null, $request->boolean('fresh')))->header('Cache-Control', 'no-store');
    }
}
