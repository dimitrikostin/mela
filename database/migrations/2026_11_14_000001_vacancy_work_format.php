<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Формат работы: remote (удалённо), onsite (на месте), hybrid (смешанный). Все прежние вакансии — удалённые.
        Schema::table('vacancies', function (Blueprint $t) {
            if (! Schema::hasColumn('vacancies', 'work_format')) {
                $t->string('work_format', 10)->default('remote')->after('employment_type');
            }
            if (! Schema::hasColumn('vacancies', 'city_id')) {
                $t->foreignId('city_id')->nullable()->after('work_format')->constrained('geo_cities')->nullOnDelete();
            }
            if (! Schema::hasColumn('vacancies', 'city')) {
                $t->string('city', 100)->nullable()->after('city_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $t) {
            if (Schema::hasColumn('vacancies', 'city_id')) {
                $t->dropConstrainedForeignId('city_id');
            }
            foreach (['city', 'work_format'] as $c) {
                if (Schema::hasColumn('vacancies', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
    }
};
