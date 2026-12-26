<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** first_published_at — первая публикация (для бейджа «Новая»); top_at — последнее событие, поднимающее услугу наверх (первая публикация, продление, новый отзыв или работа). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('executor_services', function (Blueprint $t) {
            if (! Schema::hasColumn('executor_services', 'first_published_at')) {
                $t->timestamp('first_published_at')->nullable();
            }
            if (! Schema::hasColumn('executor_services', 'top_at')) {
                $t->timestamp('top_at')->nullable()->index();
            }
        });

        DB::table('executor_services')->whereNull('first_published_at')->whereNotNull('paid_until')->update(['first_published_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('executor_services', fn (Blueprint $t) => $t->dropColumn(['first_published_at', 'top_at']));
    }
};
