<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Срок размещения вакансии запоминается в публикации (кредите) на момент покупки или начисления.
 * Если срок в админке поменяют, уже купленные публикации дают вакансии свой прежний срок.
 * Все существующие публикации получены при сроке 21 день.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('publication_credits', 'term_days')) {
            Schema::table('publication_credits', function (Blueprint $t) {
                $t->unsignedSmallInteger('term_days')->nullable()->after('total');
            });
        }
        DB::table('publication_credits')->whereNull('term_days')->update(['term_days' => 21]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('publication_credits', 'term_days')) {
            Schema::table('publication_credits', fn (Blueprint $t) => $t->dropColumn('term_days'));
        }
    }
};
