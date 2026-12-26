<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ReferenceSeeder::class,
            BillingSeeder::class,
            ServiceCategorySeeder::class,
            ExecutorTariffSeeder::class,
            GeoSeeder::class,
            CategorySeeder::class,
            AdminSeeder::class,
        ]);
    }
}
