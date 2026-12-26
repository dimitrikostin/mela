<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('mailing_consent_at')->nullable()->index();   // дата согласия на рассылку
            $t->timestamp('mailing_revoked_at')->nullable();             // дата отзыва (null — согласие действует)
            $t->string('mailing_token', 40)->nullable()->unique();      // для ссылки «Отписаться» без входа в аккаунт
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['mailing_consent_at', 'mailing_revoked_at', 'mailing_token']);
        });
    }
};
