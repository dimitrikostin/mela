<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // IP → город. Ключ — сам IP (уникален, поиск по первичному индексу). Строка создаётся один раз при первом обращении с адреса.
        Schema::create('ip_cities', function (Blueprint $t) {
            $t->string('ip', 45)->primary();
            $t->boolean('found')->default(false);                // сервис вернул город
            $t->string('city', 120)->nullable();                 // как вернул сервис
            $t->string('region', 120)->nullable();
            $t->string('region_iso', 12)->nullable();
            $t->string('country_iso', 2)->nullable();
            $t->char('geo_city_id', 26)->nullable();             // город из нашего справочника, подобранный по ответу
            $t->char('confirmed_city_id', 26)->nullable();      // город, который посетитель подтвердил или выбрал
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamps();
            $t->index('updated_at');
        });

        Schema::table('site_visits', function (Blueprint $t) {
            $t->string('city', 120)->nullable()->index();
            $t->string('region', 120)->nullable()->index();
            $t->string('country_iso', 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('site_visits', function (Blueprint $t) {
            $t->dropColumn(['city', 'region', 'country_iso']);
        });
        Schema::dropIfExists('ip_cities');
    }
};
