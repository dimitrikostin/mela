<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacancies', function (Blueprint $t) {
            // Момент, когда отсчёт срока публикации остановили (на время модерации)
            $t->timestamp('paused_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $t) {
            $t->dropColumn('paused_at');
        });
    }
};
