<?php

use Database\Seeders\GeoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Регионы и города для новой базы. Раньше их заполняла 2026_11_21_000002, но на чистой установке
 * модель города обращается к колонкам slug и name_in, которых тогда ещё нет, и миграция падала.
 * На работающей базе справочник уже заполнен — миграция ничего не меняет.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('geo_regions')->exists()) {
            (new GeoSeeder)->run();
        }
    }

    public function down(): void
    {
        // справочник не удаляем
    }
};
