<?php

namespace Database\Seeders;

use App\Models\ExecutorTariff;
use Illuminate\Database\Seeder;

/** Создаёт тарифы исполнителя, если их ещё нет. Цены, изменённые в админке, не перезаписываются. */
class ExecutorTariffSeeder extends Seeder
{
    public function run(): void
    {
        $base = (int) config('slonj.executor.base_price_kopecks', 59000);

        foreach (config('slonj.executor.discounts', [1 => 0]) as $months => $discount) {
            ExecutorTariff::firstOrCreate(['months' => $months], [
                'discount_percent' => $discount,
                'price_kopecks' => ExecutorTariff::calc($base, $months, $discount),
                'is_active' => true,
            ]);
        }
    }
}
