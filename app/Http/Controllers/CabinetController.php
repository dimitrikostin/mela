<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Кабинет магазина. Объявления, пакеты и статистика просмотров — этапы 4–5. */
class CabinetController extends Controller
{
    public function dashboard(Request $request)
    {
        return view('cabinet.dashboard', ['company' => $request->user()->company->load('type')]);
    }
}
