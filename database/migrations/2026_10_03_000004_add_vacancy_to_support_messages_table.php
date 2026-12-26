<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_messages', function (Blueprint $t) {
            // Необязательная привязка сообщения к вакансии (чат остаётся один на компанию)
            $t->foreignId('vacancy_id')->nullable()->constrained('vacancies')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('support_messages', function (Blueprint $t) {
            $t->dropConstrainedForeignId('vacancy_id');
        });
    }
};
