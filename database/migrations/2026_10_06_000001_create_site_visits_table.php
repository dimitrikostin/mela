<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Одна строка = один визит (сессия с паузой не более 30 минут). IP-адреса не хранятся.
        Schema::create('site_visits', function (Blueprint $t) {
            $t->id();
            $t->string('visitor_id', 36)->index();            // случайный идентификатор из cookie браузера
            $t->unsignedBigInteger('user_id')->nullable()->index(); // если за визит пользователь входил в аккаунт
            $t->boolean('is_new')->default(false);            // первый визит этого браузера
            $t->string('landing_path', 255);
            $t->string('referer_host', 120)->nullable();
            $t->unsignedInteger('pages')->default(1);         // просмотров страниц за визит
            $t->timestamp('started_at')->index();
            $t->timestamp('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};
