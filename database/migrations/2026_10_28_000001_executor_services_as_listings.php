<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Услуга становится самостоятельной публикацией: свой срок оплаты, своя страница, свой статус.
 * Профиль исполнителя остаётся общим (проверка личности, фото, контакты), срок размещения с него переезжает на услуги.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('executor_profiles', function (Blueprint $t) {
            $t->string('photo_path')->nullable()->after('about');
        });

        Schema::table('executor_services', function (Blueprint $t) {
            $t->string('slug')->nullable()->unique()->after('title');
            $t->unsignedSmallInteger('experience_years')->nullable()->after('description');
            $t->timestamp('paid_until')->nullable()->index();
            $t->boolean('is_blocked')->default(false)->index();
            $t->text('block_reason')->nullable();
            $t->boolean('needs_review')->default(false)->index();
            $t->unsignedInteger('views_count')->default(0);
        });

        Schema::table('executor_payments', function (Blueprint $t) {
            $t->foreignId('executor_service_id')->nullable()->after('executor_profile_id')->constrained('executor_services')->nullOnDelete();
        });

        // Уже оплаченный срок профиля переносим на все его услуги, чтобы никто не потерял оплаченное
        DB::statement('UPDATE executor_services SET paid_until = (SELECT paid_until FROM executor_profiles p WHERE p.id = executor_services.executor_profile_id)');

        // Адреса услуг
        foreach (DB::table('executor_services')->select('id', 'title')->get() as $s) {
            DB::table('executor_services')->where('id', $s->id)->update(['slug' => \Illuminate\Support\Str::limit(\Illuminate\Support\Str::slug($s->title) ?: 'service', 80, '').'-'.$s->id]);
        }

        Schema::table('executor_profiles', function (Blueprint $t) {
            $t->dropColumn('paid_until');
        });
    }

    public function down(): void
    {
        Schema::table('executor_profiles', function (Blueprint $t) {
            $t->timestamp('paid_until')->nullable()->index();
        });
        DB::statement('UPDATE executor_profiles SET paid_until = (SELECT max(paid_until) FROM executor_services s WHERE s.executor_profile_id = executor_profiles.id)');

        Schema::table('executor_payments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('executor_service_id');
        });
        Schema::table('executor_services', function (Blueprint $t) {
            $t->dropColumn(['slug', 'experience_years', 'paid_until', 'is_blocked', 'block_reason', 'needs_review', 'views_count']);
        });
        Schema::table('executor_profiles', function (Blueprint $t) {
            $t->dropColumn('photo_path');
        });
    }
};
