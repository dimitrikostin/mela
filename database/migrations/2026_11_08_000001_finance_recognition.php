<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Доход признаётся по мере оказания услуги.
     * paid_credit_id — публикация (пакета или подписки), по которой вакансия сейчас размещена: пока она идёт, деньги за неё «в ожидании».
     * refunded_kopecks — возвраты по оплатам исполнителей (для учёта в финансах).
     */
    public function up(): void
    {
        Schema::table('vacancies', function (Blueprint $t) {
            $t->unsignedBigInteger('paid_credit_id')->nullable()->index();
        });

        Schema::table('executor_payments', function (Blueprint $t) {
            $t->unsignedInteger('refunded_kopecks')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', fn (Blueprint $t) => $t->dropColumn('paid_credit_id'));
        Schema::table('executor_payments', fn (Blueprint $t) => $t->dropColumn('refunded_kopecks'));
    }
};
