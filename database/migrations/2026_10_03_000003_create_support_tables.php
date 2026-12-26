<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Один чат поддержки на компанию
        Schema::create('support_threads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $t->timestamp('last_message_at')->nullable()->index();
            $t->unsignedInteger('admin_unread_count')->default(0);   // непрочитано админом
            $t->unsignedInteger('company_unread_count')->default(0); // непрочитано компанией
            $t->timestamps();
        });

        Schema::create('support_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('support_thread_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_admin')->default(false);
            $t->text('body');
            $t->timestamps(); // created_at — время отправки

            $t->index(['support_thread_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_threads');
    }
};
