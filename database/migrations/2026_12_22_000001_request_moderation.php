<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Заявки проходят проверку администратором: статус pending «На проверке»; причина отказа — moderation_note
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', fn (Blueprint $t) => $t->string('moderation_note', 1000)->nullable());
    }

    public function down(): void
    {
        Schema::table('service_requests', fn (Blueprint $t) => $t->dropColumn('moderation_note'));
    }
};
