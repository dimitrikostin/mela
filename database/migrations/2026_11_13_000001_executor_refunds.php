<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Возвраты по оплатам исполнителей (как refunds для компаний). */
    public function up(): void
    {
        Schema::create('executor_refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('executor_payment_id')->constrained('executor_payments')->cascadeOnDelete();
            $t->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('amount_kopecks');
            $t->text('reason');
            $t->boolean('revoked')->default(false); // сокращён ли оплаченный срок услуги
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('executor_refunds');
    }
};
