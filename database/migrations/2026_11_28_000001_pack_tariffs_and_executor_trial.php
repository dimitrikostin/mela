<?php

use App\Models\ExecutorTariff;
use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Модель без подписок:
 *  - работодатели покупают пакеты на 1, 5 и 10 вакансий (690 ₽ за вакансию в одиночной покупке, 590 ₽ в пакете из 5, 490 ₽ в пакете из 10);
 *  - у исполнителей один тариф на 30 дней, первые 30 дней — бесплатно (один раз на профиль).
 * Подписки и промокоды не удаляются, их можно включить в админке («Функции сайта»).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('executor_profiles', function (Blueprint $t) {
            $t->timestamp('trial_used_at')->nullable(); // бесплатные первые 30 дней использованы
        });

        // Тарифы вакансий: цена за вакансию 690 / 590 / 490, пакет = цена × число вакансий
        foreach ([['once-1', 'Вакансия', 1, 69000, 0], ['once-5', 'Пакет 5 вакансий', 5, 295000, 1], ['once-10', 'Пакет 10 вакансий', 10, 490000, 2]] as [$slug, $name, $qty, $price, $sort]) {
            Plan::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'type' => 'one_time', 'vacancies_limit' => $qty, 'price_kopecks' => $price,
                'period_days' => null, 'billing_period' => 'month', 'sort' => $sort, 'is_active' => true,
            ]);
        }

        // Исполнители: остаётся один тариф на 30 дней, тарифы на 3 и 6 месяцев выключены
        ExecutorTariff::where('months', '>', 1)->update(['is_active' => false]);
        ExecutorTariff::where('months', 1)->update(['discount_percent' => 0, 'is_active' => true]);
    }

    public function down(): void
    {
        Schema::table('executor_profiles', fn (Blueprint $t) => $t->dropColumn('trial_used_at'));
        ExecutorTariff::where('months', '>', 1)->update(['is_active' => true]);
    }
};
