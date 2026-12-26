<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Город, который действует у посетителя на сайте (выбранный им или предложенный), в отличие от города по IP
        Schema::table('site_visits', function (Blueprint $t) {
            $t->string('city_chosen', 120)->nullable()->after('country_iso');
        });

        // Просмотры и новые визиты по минутам: для графика трафика в реальном времени
        Schema::create('traffic_minutes', function (Blueprint $t) {
            $t->timestamp('minute')->primary();
            $t->unsignedInteger('views')->default(0);
            $t->unsignedInteger('visits')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traffic_minutes');
        Schema::table('site_visits', fn (Blueprint $t) => $t->dropColumn('city_chosen'));
    }
};
