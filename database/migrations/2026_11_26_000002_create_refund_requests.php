<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Заявки на возврат из кабинета (годовые подписки и прочие случаи, когда возврат решает администратор)
        Schema::create('refund_requests', function (Blueprint $t) {
            $t->char('id', 26)->primary();
            $t->char('company_id', 26)->index();
            $t->char('payment_id', 26)->index();
            $t->text('reason')->nullable();
            $t->string('status', 12)->default('pending')->index(); // pending | approved | rejected
            $t->text('admin_note')->nullable();
            $t->char('decided_by', 26)->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_requests');
    }
};
