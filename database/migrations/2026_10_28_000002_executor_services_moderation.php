<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Услуги проверяются до публикации: новая и изменённая услуга уходит администратору, оплата только после одобрения. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('executor_services', function (Blueprint $t) {
            $t->string('moderation_status', 20)->default('pending')->index();
            $t->text('moderation_note')->nullable();
        });

        // Всё, что уже было оплачено и показывалось, считаем одобренным; остальное ждёт проверки
        DB::table('executor_services')->whereNotNull('paid_until')->update(['moderation_status' => 'approved']);

        Schema::table('executor_services', function (Blueprint $t) {
            $t->dropColumn('needs_review');
        });
    }

    public function down(): void
    {
        Schema::table('executor_services', function (Blueprint $t) {
            $t->boolean('needs_review')->default(false)->index();
        });
        Schema::table('executor_services', function (Blueprint $t) {
            $t->dropColumn(['moderation_status', 'moderation_note']);
        });
    }
};
