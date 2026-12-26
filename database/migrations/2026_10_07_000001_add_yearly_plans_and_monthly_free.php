<?php

use Database\Seeders\BillingSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $t) {
            $t->string('billing_period', 10)->default('month')->after('period_days'); // month | year
        });

        // Годовая подписка выдаёт публикации помесячно: когда выдавать следующую порцию
        Schema::table('subscriptions', function (Blueprint $t) {
            $t->timestamp('next_credit_at')->nullable()->after('current_period_end');
        });

        // Месяц, за который компании уже проверяли ежемесячную бесплатную вакансию («2026-11»)
        Schema::table('companies', function (Blueprint $t) {
            $t->string('free_refill_month', 7)->nullable();
        });

        // Уже работающим компаниям ежемесячная бесплатная вакансия начнёт выдаваться со следующего месяца
        DB::table('companies')->update(['free_refill_month' => now()->format('Y-m')]);

        // Новые цены и тарифы. Сидер идемпотентный (по slug / дням), старые платежи не меняются.
        (new BillingSeeder)->run();
    }

    public function down(): void
    {
        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn('free_refill_month'));
        Schema::table('subscriptions', fn (Blueprint $t) => $t->dropColumn('next_credit_at'));
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn('billing_period'));
    }
};
