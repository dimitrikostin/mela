<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Попытки оплаты через платёжный шлюз (Robokassa). Числовой id — это InvId в Robokassa
 * (у платежей сайта id — ULID, а Robokassa принимает только число).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gateway_payments')) {
            Schema::create('gateway_payments', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->string('provider', 20)->default('robokassa');
                $t->string('payable_type', 20);          // payment | executor_payment
                $t->string('payable_id', 26);
                $t->boolean('is_test')->default(false);
                $t->unsignedInteger('amount_kopecks');
                $t->string('status', 20)->default('pending'); // pending | paid | failed | expired | duplicate
                $t->string('op_key')->nullable();           // ключ операции Robokassa (нужен для возврата)
                $t->smallInteger('state_code')->nullable(); // последний код состояния из OpStateExt
                $t->json('receipt')->nullable();            // переданный чек 54-ФЗ
                $t->json('meta')->nullable();
                $t->text('last_error')->nullable();
                $t->timestamp('paid_at')->nullable();
                $t->timestamp('checked_at')->nullable();
                $t->timestamps();
                $t->index(['payable_type', 'payable_id']);
                $t->index(['status', 'created_at']);
            });

            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER SEQUENCE gateway_payments_id_seq RESTART WITH 1001');
            }
        }

        if (! Schema::hasTable('gateway_refunds')) {
            Schema::create('gateway_refunds', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('gateway_payment_id');
                $t->string('refund_type', 20);   // refund | executor_refund
                $t->string('refund_id', 26)->nullable();
                $t->unsignedInteger('amount_kopecks');
                $t->string('request_id')->nullable(); // requestId из Refund API
                $t->string('status', 20)->default('processing'); // processing | finished | canceled | test
                $t->text('message')->nullable();
                $t->timestamp('checked_at')->nullable();
                $t->timestamps();
                $t->foreign('gateway_payment_id')->references('id')->on('gateway_payments')->cascadeOnDelete();
                $t->index('status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_refunds');
        Schema::dropIfExists('gateway_payments');
    }
};
