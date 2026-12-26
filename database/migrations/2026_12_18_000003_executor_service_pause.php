<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Исполнитель сам снял услугу с публикации (оплаченный срок при этом идёт — п. 3.2 оферты)
        Schema::table('executor_services', function (Blueprint $t) {
            $t->boolean('is_paused')->default(false);
            $t->timestamp('paused_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('executor_services', function (Blueprint $t) {
            $t->dropColumn(['is_paused', 'paused_at']);
        });
    }
};
