<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Сумма, которую компании предложили при подаче заявки (пакет частично использован), и расчёт для администратора
        Schema::table('refund_requests', function (Blueprint $t) {
            $t->unsignedBigInteger('offer_kopecks')->nullable();
            $t->json('offer_calc')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('refund_requests', function (Blueprint $t) {
            $t->dropColumn(['offer_kopecks', 'offer_calc']);
        });
    }
};
