<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Организационно-правовые формы (ООО, ИП, ...)
        Schema::create('company_types', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
        });

        // Сфера деятельности компании (IT, юридические услуги, ...)
        Schema::create('industries', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
        });

        // Категории вакансий (для фильтра и поиска)
        Schema::create('job_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_categories');
        Schema::dropIfExists('industries');
        Schema::dropIfExists('company_types');
    }
};
