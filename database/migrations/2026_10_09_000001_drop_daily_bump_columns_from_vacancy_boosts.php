<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ежедневного поднятия больше нет: вакансия встаёт первой среди приоритетных в момент начала приоритета
        Schema::table('vacancy_boosts', function (Blueprint $t) {
            $cols = array_values(array_filter(['bumps_total', 'bumps_done', 'next_bump_at'], fn ($c) => Schema::hasColumn('vacancy_boosts', $c)));

            if ($cols) {
                $t->dropColumn($cols);
            }
        });

        // Готовых пакетов 1/3/5 больше нет: остаётся цена одних суток, число суток выбирает клиент
        DB::table('boost_options')->where('days', '<>', 1)->update(['is_active' => false]);
    }

    public function down(): void
    {
        Schema::table('vacancy_boosts', function (Blueprint $t) {
            $t->unsignedSmallInteger('bumps_total')->default(1);
            $t->unsignedSmallInteger('bumps_done')->default(0);
            $t->timestamp('next_bump_at')->nullable();
        });
    }
};
