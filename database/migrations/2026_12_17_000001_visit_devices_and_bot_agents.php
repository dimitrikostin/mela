<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Обезличенное устройство человека (без версии и полной строки User-Agent) и подтверждение, что страница открылась в настоящем браузере
        Schema::table('site_visits', function (Blueprint $t) {
            $t->string('device', 10)->nullable();      // desktop | mobile | tablet
            $t->string('browser', 30)->nullable();     // семейство браузера
            $t->string('os', 20)->nullable();          // семейство ОС
            $t->boolean('js_ok')->nullable()->index(); // браузер выполнил скрипт страницы; null — визиты до появления проверки
        });

        // Боты, скрипты и подозрительные клиенты: IP и User-Agent для защиты сайта (срок хранения — 90 дней с последнего запроса)
        Schema::create('bot_agents', function (Blueprint $t) {
            $t->id();
            $t->string('ip', 45);
            $t->string('ua_hash', 40);
            $t->string('user_agent', 400)->nullable();
            $t->string('kind', 12)->index();          // bot | script | suspicious
            $t->string('name', 40)->nullable();       // Яндекс, Google, curl, Сканер уязвимостей…
            $t->string('reason', 60)->nullable();     // почему подозрительный
            $t->boolean('ua_new')->default(false);    // такой User-Agent раньше не встречался ни с одного IP
            $t->unsignedInteger('hits')->default(0);
            $t->string('last_method', 8)->nullable();
            $t->string('last_path', 255)->nullable();
            $t->unsignedSmallInteger('last_status')->nullable();
            $t->string('city', 120)->nullable();
            $t->string('country_iso', 2)->nullable();
            $t->timestamp('first_seen_at');
            $t->timestamp('last_seen_at')->index();
            $t->unique(['ip', 'ua_hash']);
            $t->index('ua_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_agents');
        Schema::table('site_visits', function (Blueprint $t) {
            $t->dropColumn(['device', 'browser', 'os', 'js_ok']);
        });
    }
};
