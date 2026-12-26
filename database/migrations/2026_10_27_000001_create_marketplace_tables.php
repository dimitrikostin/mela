<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Согласие на обработку персональных данных: когда и с какой версией документов
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('consent_at')->nullable();
            $t->string('consent_version', 20)->nullable();
        });

        // Категории услуг: два уровня (категория → подкатегория)
        Schema::create('service_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('service_categories')->nullOnDelete();
            $t->string('name', 120);
            $t->string('slug', 160)->unique();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['parent_id', 'sort']);
        });

        // Профиль исполнителя (самозанятый, ИП или организация)
        Schema::create('executor_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('legal_form', 20);                 // selfemployed | ip | ooo
            $t->string('display_name', 150);
            $t->string('inn', 12)->unique();
            $t->string('city', 100)->nullable();
            $t->text('about')->nullable();
            $t->unsignedTinyInteger('experience_years')->nullable();
            $t->text('phone')->nullable();               // шифруется на уровне модели; показывается только по решению исполнителя
            $t->boolean('works_remote')->default(true);
            $t->boolean('works_onsite')->default(false);
            $t->string('slug', 190)->nullable()->unique();
            $t->string('status', 20)->default('draft')->index(); // draft | pending | approved | rejected | blocked
            $t->text('rejection_reason')->nullable();
            $t->timestamp('moderated_at')->nullable();
            $t->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->boolean('needs_review')->default(false); // после одобрения исполнитель изменил публичные поля
            $t->timestamp('paid_until')->nullable()->index();
            $t->decimal('rating_avg', 3, 2)->default(0);
            $t->unsignedInteger('reviews_count')->default(0);
            $t->unsignedInteger('views_count')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });

        // Услуги исполнителя: каждая привязана к подкатегории
        Schema::create('executor_services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('executor_profile_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_category_id')->constrained('service_categories');
            $t->string('title', 150);
            $t->text('description')->nullable();
            $t->unsignedInteger('price_from_kopecks')->nullable();
            $t->string('price_unit', 20)->default('job'); // job | hour | day | m2 | piece
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
            $t->index('service_category_id');
        });

        // Тарифы исполнителя: срок в месяцах, скидка, итоговая цена
        Schema::create('executor_tariffs', function (Blueprint $t) {
            $t->id();
            $t->unsignedTinyInteger('months')->unique();
            $t->unsignedTinyInteger('discount_percent')->default(0);
            $t->unsignedInteger('price_kopecks');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('executor_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('executor_profile_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('months');
            $t->unsignedInteger('amount_kopecks');
            $t->string('status', 20)->default('pending')->index(); // pending | paid | failed | refunded
            $t->string('provider', 30)->nullable();
            $t->string('provider_payment_id')->nullable()->index();
            $t->jsonb('meta')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        // Справочники заполняет миграция 2026_11_21_000002 (после перехода на ULID): модели уже работают с ULID,
        // а здесь первичные ключи ещё числовые — вставка через модели на новой базе упала бы.
    }

    public function down(): void
    {
        Schema::dropIfExists('executor_payments');
        Schema::dropIfExists('executor_tariffs');
        Schema::dropIfExists('executor_services');
        Schema::dropIfExists('executor_profiles');
        Schema::dropIfExists('service_categories');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['consent_at', 'consent_version']));
    }
};
