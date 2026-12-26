<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Напоминания об окончании публикации услуги: какой порог (14/7/3/1 день, 0 — «закончилась») уже отправлен
        // и для какого значения paid_until. После продления paid_until меняется, и напоминания начинаются заново.
        Schema::table('executor_services', function (Blueprint $t) {
            $t->unsignedSmallInteger('expiry_notice_days')->nullable();
            $t->timestamp('expiry_notice_for')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('executor_services', function (Blueprint $t) {
            $t->dropColumn(['expiry_notice_days', 'expiry_notice_for']);
        });
    }
};
