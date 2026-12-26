<?php

use Database\Seeders\ExecutorTariffSeeder;
use Database\Seeders\GeoSeeder;
use Database\Seeders\ServiceCategorySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Справочники для новой базы: регионы и города, категории услуг, тарифы исполнителей.
 * Раньше их заполняли миграции 2026_10_27 и 2026_11_02, но модели уже используют ULID, а до миграции
 * 2026_11_21_000001 ключи числовые — на новой базе вставка падала. Теперь заполняем после перехода на ULID.
 * На уже работающей базе таблицы не пустые, и миграция ничего не меняет.
 */
return new class extends Migration
{
    public function up(): void
    {
        // На новой базе модель города уже пишет slug и name_in, а эти колонки появятся только в 2026_12_20_000002.
        // Тогда справочник заполняет миграция 2026_12_26_000001_seed_geo_fresh_install.
        if (! DB::table('geo_regions')->exists() && Schema::hasColumn('geo_cities', 'slug')) {
            (new GeoSeeder)->run();
            // города, введённые текстом раньше, привязываем к справочнику (как в 2026_11_02)
            foreach (['executor_profiles', 'service_requests'] as $table) {
                DB::statement("UPDATE {$table} t SET city_id = c.id FROM geo_cities c WHERE t.city_id IS NULL AND t.city IS NOT NULL AND lower(trim(t.city)) = lower(c.name)");
            }
        }
        if (! DB::table('service_categories')->exists()) {
            (new ServiceCategorySeeder)->run();
        }
        if (! DB::table('executor_tariffs')->exists()) {
            (new ExecutorTariffSeeder)->run();
        }
    }

    public function down(): void
    {
        // справочники не удаляем
    }
};
