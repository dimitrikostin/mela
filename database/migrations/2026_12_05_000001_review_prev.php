<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Снимок полей до правки одобренной вакансии/услуги: админ при повторной модерации видит «было / стало»
        foreach (['vacancies', 'executor_services'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->json('review_prev')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['vacancies', 'executor_services'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('review_prev'));
        }
    }
};
