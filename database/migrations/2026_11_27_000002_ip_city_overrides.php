<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Исключения: для этого IP всегда показывается заданный администратором город (тесты, свои адреса)
        Schema::table('ip_cities', function (Blueprint $t) {
            $t->boolean('forced')->default(false)->index();
            $t->string('note', 160)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ip_cities', fn (Blueprint $t) => $t->dropColumn(['forced', 'note']));
    }
};
