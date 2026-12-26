<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Фото в чате, жалобы на собеседников, чат с поддержкой для исполнителей и заказчиков. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversation_messages', function (Blueprint $t) {
            $t->string('image_path')->nullable()->after('body');
        });

        Schema::create('complaints', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $t->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('against_user_id')->constrained('users')->cascadeOnDelete();
            $t->string('reason', 30);
            $t->text('comment')->nullable();
            $t->string('status', 12)->default('new')->index(); // new | resolved
            $t->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('admin_note')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();

            $t->index(['conversation_id', 'reporter_id']);
        });

        // Поддержка: тема может принадлежать пользователю (исполнитель или заказчик), а не только компании
        Schema::table('support_threads', function (Blueprint $t) {
            $t->dropUnique(['company_id']);
        });
        DB::statement('ALTER TABLE support_threads ALTER COLUMN company_id DROP NOT NULL');
        Schema::table('support_threads', function (Blueprint $t) {
            $t->foreignId('user_id')->nullable()->unique()->after('company_id')->constrained('users')->cascadeOnDelete();
            $t->string('kind', 12)->default('company')->index(); // company | executor | customer
            $t->unique('company_id');
        });
    }

    public function down(): void
    {
        Schema::table('support_threads', function (Blueprint $t) {
            $t->dropUnique(['company_id']);
            $t->dropConstrainedForeignId('user_id');
            $t->dropColumn('kind');
        });
        DB::table('support_threads')->whereNull('company_id')->delete();
        DB::statement('ALTER TABLE support_threads ALTER COLUMN company_id SET NOT NULL');
        Schema::table('support_threads', function (Blueprint $t) {
            $t->unique('company_id');
        });

        Schema::dropIfExists('complaints');
        Schema::table('conversation_messages', function (Blueprint $t) {
            $t->dropColumn('image_path');
        });
    }
};
