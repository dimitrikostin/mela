<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Один отзыв на подтверждённый заказ. Отзывы не удаляются: администратор может скрыть (is_hidden), рейтинг считается по видимым
        Schema::create('executor_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_order_id')->unique()->constrained('service_orders')->cascadeOnDelete();
            $t->foreignId('executor_profile_id')->constrained('executor_profiles')->cascadeOnDelete();
            $t->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('executor_service_id')->nullable()->constrained('executor_services')->nullOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->text('comment')->nullable();
            $t->text('reply')->nullable();
            $t->timestamp('replied_at')->nullable();
            $t->text('dispute_note')->nullable();       // исполнитель оспаривает отзыв
            $t->timestamp('disputed_at')->nullable()->index();
            $t->boolean('is_hidden')->default(false)->index();
            $t->text('hidden_reason')->nullable();
            $t->timestamps();

            $t->index(['executor_profile_id', 'is_hidden', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('executor_reviews');
    }
};
