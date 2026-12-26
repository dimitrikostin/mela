<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // История нагрузки сервера: замер каждые 10 секунд (команда metrics:sample), хранится 7 дней
        Schema::create('server_metrics', function (Blueprint $t) {
            $t->id();
            $t->timestamp('at')->index();
            $t->float('cpu')->nullable();          // %
            $t->float('load1')->nullable();
            $t->float('mem')->nullable();          // % занято
            $t->float('swap_mb')->nullable();      // занято swap, МБ
            $t->float('disk_read')->nullable();    // КБ/с
            $t->float('disk_write')->nullable();   // КБ/с
            $t->float('disk_util')->nullable();    // %
            $t->float('net_rx')->nullable();       // КБ/с
            $t->float('net_tx')->nullable();       // КБ/с
            $t->unsignedSmallInteger('pg_conn')->nullable();
            $t->unsignedSmallInteger('pg_active')->nullable();
            $t->float('pg_tps')->nullable();
            $t->float('redis_ms')->nullable();
            $t->unsignedSmallInteger('fpm')->nullable();      // процессов PHP-FPM
            $t->unsignedInteger('queue')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_metrics');
    }
};
