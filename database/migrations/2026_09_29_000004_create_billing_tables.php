<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Тарифы: разовые пакеты и ежемесячные подписки
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('type', 20);                       // one_time | subscription
            $t->unsignedInteger('vacancies_limit');       // сколько публикаций даёт тариф
            $t->unsignedInteger('price_kopecks');
            $t->unsignedSmallInteger('period_days')->nullable(); // для подписки (30)
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Приоритетное размещение: 1 / 3 / 5 дней
        Schema::create('boost_options', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('days');
            $t->unsignedInteger('price_kopecks');
            $t->boolean('is_active')->default(true);
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->constrained('plans');
            $t->string('status', 20)->default('active')->index(); // active|canceled|expired|pending
            $t->boolean('auto_renew')->default(true);
            $t->timestamp('starts_at');
            $t->timestamp('current_period_end');
            $t->timestamp('canceled_at')->nullable();
            $t->string('provider_subscription_id')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'status']);
        });

        // Платежи (провайдер пока не выбран — поля универсальные)
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('purpose', 30);                    // plan | subscription | boost
            $t->unsignedBigInteger('plan_id')->nullable();
            $t->unsignedBigInteger('boost_option_id')->nullable();
            $t->unsignedBigInteger('vacancy_id')->nullable();
            $t->unsignedInteger('amount_kopecks');
            $t->string('currency', 3)->default('RUB');
            $t->string('status', 20)->default('pending')->index(); // pending|paid|failed|refunded
            $t->string('provider', 30)->nullable();
            $t->string('provider_payment_id')->nullable()->index();
            $t->jsonb('meta')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        // Кредиты на публикацию (бесплатные, купленные, из подписки)
        Schema::create('publication_credits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('source', 20);                     // free | purchase | subscription
            $t->unsignedInteger('total');
            $t->unsignedInteger('used')->default(0);
            $t->timestamp('expires_at')->nullable();
            $t->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $t->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $t->timestamps();
            $t->index(['company_id', 'source']);
        });

        Schema::create('vacancy_boosts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vacancy_id')->constrained()->cascadeOnDelete();
            $t->foreignId('boost_option_id')->constrained('boost_options');
            $t->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $t->timestamp('starts_at');
            $t->timestamp('ends_at')->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacancy_boosts');
        Schema::dropIfExists('publication_credits');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('boost_options');
        Schema::dropIfExists('plans');
    }
};
