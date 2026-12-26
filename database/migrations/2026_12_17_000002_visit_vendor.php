<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Марка устройства (Apple, Samsung, Xiaomi…) — без модели
        Schema::table('site_visits', function (Blueprint $t) {
            $t->string('vendor', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('site_visits', function (Blueprint $t) {
            $t->dropColumn('vendor');
        });
    }
};
