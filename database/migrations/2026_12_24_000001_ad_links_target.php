<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Рекламная ссылка может вести на любую публичную страницу сайта: /rabota/kovrov?pid=…; пусто — на главную
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ad_links', function (Blueprint $t) {
            $t->string('target_path', 200)->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('ad_links', function (Blueprint $t) {
            $t->dropColumn('target_path');
        });
    }
};
