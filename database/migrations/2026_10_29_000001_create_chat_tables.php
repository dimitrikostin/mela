<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Переписка заказчика с исполнителем. Одна беседа на пару «заказчик — профиль исполнителя».
 * Удаление переписки у одной из сторон ничего не стирает: сообщения получают у этой стороны статус suspended
 * и пропадают только из её списка. У собеседника они остаются.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('executor_profile_id')->constrained('executor_profiles')->cascadeOnDelete();
            $t->foreignId('executor_user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('executor_service_id')->nullable()->constrained('executor_services')->nullOnDelete();
            $t->timestamp('contacts_shown_at')->nullable();
            $t->timestamp('last_message_at')->nullable()->index();
            $t->unsignedInteger('customer_unread')->default(0);
            $t->unsignedInteger('executor_unread')->default(0);
            $t->string('customer_status', 12)->default('active');
            $t->string('executor_status', 12)->default('active');
            $t->timestamp('customer_suspended_at')->nullable();
            $t->timestamp('executor_suspended_at')->nullable();
            $t->timestamps();

            $t->unique(['customer_id', 'executor_profile_id']);
            $t->index('executor_user_id');
        });

        Schema::create('conversation_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $t->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete(); // null — системное сообщение
            $t->string('kind', 10)->default('text'); // text | system
            $t->text('body');
            $t->foreignId('executor_service_id')->nullable()->constrained('executor_services')->nullOnDelete();
            $t->string('customer_status', 12)->default('active');
            $t->string('executor_status', 12)->default('active');
            $t->timestamps();

            $t->index(['conversation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_messages');
        Schema::dropIfExists('conversations');
    }
};
