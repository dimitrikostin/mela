<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Заявки заказчиков (доска заявок). Не удаляются: отменённые и закрытые остаются в истории заказчика
        Schema::create('service_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('service_category_id')->constrained('service_categories');
            $t->string('title', 150);
            $t->text('description');
            $t->unsignedBigInteger('budget_kopecks')->nullable();
            $t->string('city', 100)->nullable();
            $t->boolean('is_remote')->default(false);
            $t->string('status', 14)->default('open')->index(); // open | in_progress | closed | cancelled
            $t->timestamp('expires_at')->nullable()->index();
            $t->boolean('is_blocked')->default(false)->index();
            $t->text('block_reason')->nullable();
            $t->unsignedInteger('responses_count')->default(0);
            $t->unsignedInteger('views_count')->default(0);
            $t->timestamps();

            $t->index(['status', 'is_blocked', 'expires_at']);
        });

        Schema::create('request_responses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_request_id')->constrained('service_requests')->cascadeOnDelete();
            $t->foreignId('executor_profile_id')->constrained('executor_profiles')->cascadeOnDelete();
            $t->foreignId('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $t->text('message');
            $t->unsignedBigInteger('price_kopecks')->nullable();
            $t->string('status', 10)->default('sent'); // sent | chosen
            $t->timestamps();

            $t->unique(['service_request_id', 'executor_profile_id']);
        });

        Schema::create('service_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('executor_profile_id')->constrained('executor_profiles')->cascadeOnDelete();
            $t->foreignId('executor_user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('executor_service_id')->nullable()->constrained('executor_services')->nullOnDelete();
            $t->foreignId('service_request_id')->nullable()->constrained('service_requests')->nullOnDelete();
            $t->foreignId('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $t->string('title', 150);
            $t->unsignedBigInteger('price_kopecks')->nullable();
            // proposed — предложен исполнителю; in_progress — принят; review — исполнитель отметил выполненным, ждёт заказчика;
            // done — подтверждён; declined — исполнитель отказался; cancelled — отменён
            $t->string('status', 12)->default('proposed')->index();
            $t->string('cancelled_by', 10)->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('executor_done_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->boolean('auto_confirmed')->default(false);
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();

            $t->index(['customer_id', 'status']);
            $t->index(['executor_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_orders');
        Schema::dropIfExists('request_responses');
        Schema::dropIfExists('service_requests');
    }
};
