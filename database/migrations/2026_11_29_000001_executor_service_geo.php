<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Компания-исполнитель может оказывать отдельные услуги в других городах или удалённо:
        // у такой услуги свой город (один) либо отметка «удалённо». Без своего места услуга наследует место профиля.
        Schema::table('executor_profiles', function (Blueprint $t) {
            $t->boolean('serves_other_cities')->default(false);
        });

        Schema::table('executor_services', function (Blueprint $t) {
            $t->boolean('is_remote')->default(false);
            $t->char('city_id', 26)->nullable()->index();
            $t->foreign('city_id')->references('id')->on('geo_cities')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('executor_services', function (Blueprint $t) {
            $t->dropForeign(['city_id']);
            $t->dropColumn(['is_remote', 'city_id']);
        });
        Schema::table('executor_profiles', function (Blueprint $t) {
            $t->dropColumn('serves_other_cities');
        });
    }
};
