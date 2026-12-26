<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Черновики: заявка и услуга могут быть сохранены не полностью заполненными (категория и описание необязательны). */
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $t) {
            $t->unsignedBigInteger('service_category_id')->nullable()->change();
            $t->text('description')->nullable()->change();
        });

        Schema::table('executor_services', function (Blueprint $t) {
            $t->unsignedBigInteger('service_category_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Черновики без категории удалить нельзя без потери данных, поэтому откат только убирает их
        \DB::table('service_requests')->where('status', 'draft')->delete();
        \DB::table('executor_services')->where('moderation_status', 'draft')->delete();
    }
};
