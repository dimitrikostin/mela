<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $t) {
            $t->unsignedInteger('refunded_kopecks')->default(0); // сколько уже возвращено
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('amount_kopecks');
            $t->text('reason');
            $t->boolean('revoked')->default(false);          // отозваны ли оплаченные услуги
            $t->string('provider_refund_id')->nullable();    // для реального платёжного провайдера
            $t->timestamps();
        });

        // Общая лента событий для администраторов
        Schema::create('admin_notifications', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->default('info'); // info | success | warning | danger
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('url')->nullable();
            $t->timestamp('read_at')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notifications');
        Schema::dropIfExists('refunds');
        Schema::table('payments', function (Blueprint $t) {
            $t->dropColumn('refunded_kopecks');
        });
    }
};
