<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // К сообщению в чате можно приложить свою заявку: исполнитель откроет её одним нажатием
        Schema::table('conversation_messages', function (Blueprint $t) {
            $t->foreignUlid('service_request_id')->nullable()->constrained('service_requests')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('conversation_messages', function (Blueprint $t) {
            $t->dropConstrainedForeignId('service_request_id');
        });
    }
};
