<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Колонка logo_path есть в таблице компаний с самого начала; добавляем только если её вдруг нет. */
    public function up(): void
    {
        if (! Schema::hasColumn('companies', 'logo_path')) {
            Schema::table('companies', function (Blueprint $t) {
                $t->string('logo_path')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Колонка принадлежит исходной схеме, не удаляем
    }
};
