<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Название "vacancies", т.к. "jobs" занято таблицей очередей Laravel
        Schema::create('vacancies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('job_category_id')->constrained('job_categories');

            $t->string('title');
            $t->string('slug')->unique();
            $t->text('description');
            $t->unsignedInteger('salary_from')->nullable();
            $t->unsignedInteger('salary_to')->nullable();
            $t->string('currency', 3)->default('RUB');
            $t->string('employment_type', 30)->default('full_time'); // full_time|part_time|project|internship
            $t->string('external_url', 2048);          // ссылка на вакансию у работодателя

            // draft|pending|approved|rejected|expired|archived
            $t->string('status', 20)->default('draft');
            $t->text('moderation_note')->nullable();
            $t->timestamp('moderated_at')->nullable();
            $t->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();

            $t->timestamp('published_at')->nullable();
            $t->timestamp('expires_at')->nullable();       // published_at + 21 день
            $t->timestamp('priority_until')->nullable();   // денормализация для сортировки

            $t->unsignedInteger('views_count')->default(0);
            $t->unsignedInteger('clicks_count')->default(0);

            $t->timestamps();
            $t->softDeletes(); // "корзина": пользователю удалено, админу видно

            $t->index(['status', 'expires_at']);
            $t->index(['status', 'priority_until', 'published_at']);
            $t->index(['company_id', 'status']);
        });

        // Полнотекстовый поиск PostgreSQL (русский язык)
        DB::statement("
            ALTER TABLE vacancies ADD COLUMN search_vector tsvector
            GENERATED ALWAYS AS (
                setweight(to_tsvector('russian', coalesce(title, '')), 'A') ||
                setweight(to_tsvector('russian', coalesce(description, '')), 'B')
            ) STORED
        ");
        DB::statement('CREATE INDEX vacancies_search_vector_gin ON vacancies USING GIN (search_vector)');
    }

    public function down(): void
    {
        Schema::dropIfExists('vacancies');
    }
};
