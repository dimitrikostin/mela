<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Кабинет частного владельца. */
class MeController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();

        // У магазина один кабинет
        if ($user->isCompany()) {
            return redirect()->route('cabinet.dashboard');
        }

        return view('me.dashboard', ['user' => $user]);
    }
}
