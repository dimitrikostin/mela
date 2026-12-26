<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publication_credits', function (Blueprint $t) {
            $t->timestamp('carried_at')->nullable(); // публикации месяца подписки без единой вакансии перенесены на следующий период (один раз)
        });
    }

    public function down(): void
    {
        Schema::table('publication_credits', function (Blueprint $t) {
            $t->dropColumn('carried_at');
        });
    }
};
