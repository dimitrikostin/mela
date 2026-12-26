<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Триграммные индексы ускоряют поиск по корням слов (ILIKE '%корень%'). */
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        foreach (['vacancies', 'executor_services', 'service_requests'] as $table) {
            DB::statement("CREATE INDEX IF NOT EXISTS {$table}_title_trgm ON {$table} USING gin (title gin_trgm_ops)");
            DB::statement("CREATE INDEX IF NOT EXISTS {$table}_description_trgm ON {$table} USING gin (description gin_trgm_ops)");
        }
    }

    public function down(): void
    {
        foreach (['vacancies', 'executor_services', 'service_requests'] as $table) {
            DB::statement("DROP INDEX IF EXISTS {$table}_title_trgm");
            DB::statement("DROP INDEX IF EXISTS {$table}_description_trgm");
        }
    }
};
