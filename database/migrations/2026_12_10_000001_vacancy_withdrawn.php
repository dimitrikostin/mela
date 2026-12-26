<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacancies', function (Blueprint $t) {
            $t->timestamp('withdrawn_at')->nullable();              // когда компания сняла вакансию в течение часа после публикации
            $t->string('withdrawn_hash', 40)->nullable();           // отпечаток содержания на момент снятия: если не менялось — можно вернуть без модерации
            $t->timestamp('withdrawn_published_at')->nullable();
            $t->timestamp('withdrawn_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $t) {
            $t->dropColumn(['withdrawn_at', 'withdrawn_hash', 'withdrawn_published_at', 'withdrawn_expires_at']);
        });
    }
};
