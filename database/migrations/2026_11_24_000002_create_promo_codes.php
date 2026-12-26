<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->string('code', 40)->unique();
            $t->string('scope', 12)->default('all');          // plan (тарифы вакансий) | executor | all
            $t->string('discount_type', 8);                    // percent | fixed
            $t->unsignedInteger('discount_value');             // проценты или копейки
            $t->string('mode', 10)->default('reusable');       // reusable — для всех | personal — для одного пользователя, один раз
            $t->foreignUlid('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->unsignedInteger('max_uses')->nullable();       // общий лимит применений (для всех)
            $t->unsignedInteger('used_count')->default(0);
            $t->boolean('is_active')->default(true);
            $t->string('note', 200)->nullable();
            $t->timestamps();
        });

        Schema::create('promo_redemptions', function (Blueprint $t) {
            $t->id();
            $t->foreignUlid('promo_code_id')->constrained('promo_codes')->cascadeOnDelete();
            $t->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $t->string('payment_type', 10);                    // plan | executor
            $t->string('payment_id', 26);
            $t->unsignedBigInteger('discount_kopecks');
            $t->timestamps();
            $t->unique(['promo_code_id', 'user_id']);          // один человек — один раз по одному коду
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_redemptions');
        Schema::dropIfExists('promo_codes');
    }
};
