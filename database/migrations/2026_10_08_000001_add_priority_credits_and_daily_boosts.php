<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Пакеты дней приоритета: покупаются отдельно, потом применяются к любой вакансии (как пакеты публикаций)
        Schema::create('priority_credits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('total_days');
            $t->unsignedSmallInteger('used_days')->default(0);
            $t->timestamp('expires_at')->nullable();
            $t->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $t->timestamps();
            $t->index(['company_id', 'expires_at']);
        });

        // Приоритет теперь применяется из пакета, а не покупается под вакансию
        Schema::table('vacancy_boosts', function (Blueprint $t) {
            $t->unsignedBigInteger('boost_option_id')->nullable()->change();
        });

        Schema::table('vacancy_boosts', function (Blueprint $t) {
            $t->unsignedSmallInteger('days')->default(1);           // сколько суток приоритета в этом применении
            $t->unsignedSmallInteger('bumps_total')->default(1);    // сколько раз вакансию поднимут на первое место
            $t->unsignedSmallInteger('bumps_done')->default(0);
            $t->timestamp('next_bump_at')->nullable()->index();
            $t->jsonb('allocations')->nullable();                   // из каких пакетов списаны сутки: [{credit_id, days}]
            $t->timestamp('stopped_at')->nullable();
        });

        Schema::table('vacancies', function (Blueprint $t) {
            $t->timestamp('priority_bumped_at')->nullable();        // последнее поднятие на первое место среди приоритетных
        });

        // Прежние покупки приоритета (если были)
        DB::statement('UPDATE vacancy_boosts SET days = COALESCE((SELECT days FROM boost_options o WHERE o.id = vacancy_boosts.boost_option_id), 1), bumps_done = 1');
        DB::statement('UPDATE vacancies SET priority_bumped_at = (SELECT max(starts_at) FROM vacancy_boosts b WHERE b.vacancy_id = vacancies.id) WHERE priority_until IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('vacancies', fn (Blueprint $t) => $t->dropColumn('priority_bumped_at'));
        Schema::table('vacancy_boosts', fn (Blueprint $t) => $t->dropColumn(['days', 'bumps_total', 'bumps_done', 'next_bump_at', 'allocations', 'stopped_at']));
        Schema::dropIfExists('priority_credits');
    }
};
