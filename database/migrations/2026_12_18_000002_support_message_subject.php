<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // О чём обращение: услуга, работа или заявка пользователя (service|work|request + id) и название на момент отправки
        Schema::table('support_messages', function (Blueprint $t) {
            $t->string('subject_type', 12)->nullable();
            $t->string('subject_id', 40)->nullable();
            $t->string('subject_title', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('support_messages', function (Blueprint $t) {
            $t->dropColumn(['subject_type', 'subject_id', 'subject_title']);
        });
    }
};
