<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacancies', function (Blueprint $t) {
            $t->boolean('salary_fixed')->default(false);
            // Порог (7, 3 или 1 день), о котором компанию уже предупредили; сбрасывается при смене срока
            $t->unsignedSmallInteger('expiry_notice_days')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $t) {
            $t->dropColumn(['salary_fixed', 'expiry_notice_days']);
        });
    }
};
