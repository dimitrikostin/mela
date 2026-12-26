<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geo_regions', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('zone', 40)->index(); // регионы одной зоны видят друг друга: Москва и Московская область
        });

        Schema::create('geo_cities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('geo_region_id')->constrained('geo_regions')->cascadeOnDelete();
            $t->string('name');
            $t->boolean('is_center')->default(false);
            $t->unsignedSmallInteger('sort')->default(0);

            $t->unique(['geo_region_id', 'name']);
            $t->index('name');
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('city_id')->nullable()->constrained('geo_cities')->nullOnDelete();
        });
        Schema::table('executor_profiles', function (Blueprint $t) {
            $t->foreignId('city_id')->nullable()->constrained('geo_cities')->nullOnDelete();
        });
        Schema::table('service_requests', function (Blueprint $t) {
            $t->foreignId('city_id')->nullable()->constrained('geo_cities')->nullOnDelete();
        });

        // Справочник городов заполняет миграция 2026_11_21_000002 (после перехода на ULID).

        // Города, введённые текстом раньше, привязываем к справочнику по названию
        foreach (['executor_profiles', 'service_requests'] as $table) {
            DB::statement("UPDATE {$table} t SET city_id = c.id FROM geo_cities c WHERE t.city_id IS NULL AND t.city IS NOT NULL AND lower(trim(t.city)) = lower(c.name)");
        }
    }

    public function down(): void
    {
        foreach (['service_requests', 'executor_profiles', 'users'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropConstrainedForeignId('city_id'));
        }
        Schema::dropIfExists('geo_cities');
        Schema::dropIfExists('geo_regions');
    }
};
