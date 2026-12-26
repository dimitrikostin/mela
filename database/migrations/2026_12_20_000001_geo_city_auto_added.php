<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Города, которые сайт добавил в справочник сам по ответу DaData (город по IP): отмечаются, чтобы их можно было проверить в админке
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('geo_cities', fn (Blueprint $t) => $t->timestamp('auto_added_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('geo_cities', fn (Blueprint $t) => $t->dropColumn('auto_added_at'));
    }
};
