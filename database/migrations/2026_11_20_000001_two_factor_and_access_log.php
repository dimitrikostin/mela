<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Одноразовые коды входа (хранятся только в виде хэша)
        Schema::create('login_codes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('code_hash', 64);
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('sent_at');
            $t->timestamps();
            $t->index('user_id');
        });

        // Доверенные браузеры: код не запрашивается 30 дней
        Schema::create('trusted_devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('token_hash', 64)->unique();
            $t->string('user_agent', 255)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at');
            $t->timestamps();
            $t->index('user_id');
        });

        // Журнал доступа к информационной системе персональных данных
        Schema::create('access_logs', function (Blueprint $t) {
            $t->id();
            $t->string('event', 60)->index();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // кто выполнил действие
            $t->string('subject_type', 50)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->jsonb('details')->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
            $t->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_logs');
        Schema::dropIfExists('trusted_devices');
        Schema::dropIfExists('login_codes');
    }
};
