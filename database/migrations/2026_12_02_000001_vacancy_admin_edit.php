<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Что администратор изменил в вакансии (было / стало): показывается компании
        Schema::table('vacancies', function (Blueprint $t) {
            $t->json('admin_edit')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $t) {
            $t->dropColumn('admin_edit');
        });
    }
};
