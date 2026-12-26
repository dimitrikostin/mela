<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BillingSeeder extends Seeder
{
    public function run(): void
    {
        // Цены в копейках. Поле «period»: month — 30 дней, year — 365 дней (публикации выдаются помесячно).
        $plans = [
            // name, slug, type, vacancies, price, period_days, period
            ['Вакансия', 'once-1', 'one_time', 1, 69000, null, 'month'],
            ['Пакет 5 вакансий', 'once-5', 'one_time', 5, 295000, null, 'month'],
            ['Пакет 10 вакансий', 'once-10', 'one_time', 10, 490000, null, 'month'],
            ['Подписка Старт (5 вакансий/мес)', 'sub-start', 'subscription', 5, 249000, 30, 'month'],
            ['Подписка Бизнес (15 вакансий/мес)', 'sub-business', 'subscription', 15, 499000, 30, 'month'],
            ['Подписка Про (50 вакансий/мес)', 'sub-pro', 'subscription', 50, 1499000, 30, 'month'],
            ['Подписка Старт на год (5 вакансий/мес)', 'sub-start-year', 'subscription', 5, 2299000, 365, 'year'],
            ['Подписка Бизнес на год (15 вакансий/мес)', 'sub-business-year', 'subscription', 15, 4990000, 365, 'year'],
            ['Подписка Про на год (50 вакансий/мес)', 'sub-pro-year', 'subscription', 50, 13990000, 365, 'year'],
        ];

        foreach ($plans as $i => [$name, $slug, $type, $limit, $price, $days, $period]) {
            DB::table('plans')->updateOrInsert(['slug' => $slug], [
                'name' => $name, 'type' => $type, 'vacancies_limit' => $limit,
                'price_kopecks' => $price, 'period_days' => $days, 'billing_period' => $period,
                'sort' => $i, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Приоритетное размещение: одна цена за сутки, число суток клиент выбирает сам
        $exists = DB::table('boost_options')->where('days', 1)->exists();

        if ($exists) {
            DB::table('boost_options')->where('days', 1)->update(['price_kopecks' => 49900, 'is_active' => true]);
        } else {
            DB::table('boost_options')->insert(['days' => 1, 'price_kopecks' => 49900, 'is_active' => true]);
        }

        DB::table('boost_options')->where('days', '<>', 1)->update(['is_active' => false]);
    }
}
