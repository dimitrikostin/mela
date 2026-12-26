<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Журнал обращений субъектов персональных данных
        Schema::create('pd_requests', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->timestamp('received_at')->index();
            $t->string('subject', 255);                 // кто обратился
            $t->string('channel', 40)->default('email'); // email | site | post | other
            $t->string('kind', 30);                      // access | rectify | delete | withdraw | stop_distribution | objection | other
            $t->text('content')->nullable();
            $t->date('deadline_at')->nullable();
            $t->timestamp('answered_at')->nullable();
            $t->text('result')->nullable();
            $t->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // Журнал инцидентов с персональными данными
        Schema::create('pd_incidents', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->timestamp('detected_at')->index();
            $t->text('description');
            $t->string('data_scope', 255)->nullable();   // какие данные и сколько субъектов затронуто
            $t->text('cause')->nullable();
            $t->timestamp('rkn_notified_at')->nullable(); // первичное уведомление РКН (24 часа)
            $t->timestamp('rkn_result_at')->nullable();   // результаты расследования (72 часа)
            $t->text('measures')->nullable();
            $t->string('status', 20)->default('open');   // open | closed
            $t->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // Журнал просмотра журнала доступа
        Schema::create('log_reviews', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->timestamp('reviewed_at')->index();
            $t->date('period_from');
            $t->date('period_to');
            $t->text('findings')->nullable();
            $t->text('measures')->nullable();
            $t->foreignUlid('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_reviews');
        Schema::dropIfExists('pd_incidents');
        Schema::dropIfExists('pd_requests');
    }
};
