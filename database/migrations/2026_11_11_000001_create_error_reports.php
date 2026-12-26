<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Журнал ошибок сайта: одинаковые ошибки склеиваются по отпечатку (класс + файл + строка), счётчик растёт. */
    public function up(): void
    {
        Schema::create('error_reports', function (Blueprint $t) {
            $t->id();
            $t->string('fingerprint', 40)->unique();
            $t->string('public_token', 32)->unique();      // его получает посетитель на странице ошибки, чтобы отправить сообщение
            $t->string('exception', 255);
            $t->text('message')->nullable();
            $t->string('file', 500)->nullable();
            $t->unsignedInteger('line')->nullable();
            $t->longText('trace')->nullable();
            $t->string('method', 10)->nullable();
            $t->string('path', 500)->nullable();            // без query-строки: в ней могут быть подписи и токены
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 12)->default('new')->index(); // new | seen | resolved
            $t->unsignedInteger('occurrences')->default(1);
            $t->unsignedInteger('user_reports')->default(0);   // сколько раз посетители нажали «Отправить разработчикам»
            $t->json('user_comments')->nullable();
            $t->timestamp('first_seen_at');
            $t->timestamp('last_seen_at')->index();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_reports');
    }
};
