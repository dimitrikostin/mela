<?php

namespace App\Http\Controllers;

/** Публичная страница «Тарифы»: условия из config/mela.php. */
class TariffsController extends Controller
{
    public function __invoke()
    {
        return view('pages.tariffs', [
            'free' => (int) config('mela.free_per_month', 2),
            'price' => (int) config('mela.price', 190),
            'days' => (int) config('mela.period_days', 30),
        ]);
    }
}
