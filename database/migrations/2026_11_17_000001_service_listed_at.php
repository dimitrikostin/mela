<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Порядок услуг в каталоге: listed_at — «когда услуга последний раз поднималась в списке» (бесплатно, раз в месяц и при повторном размещении). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('executor_services', 'listed_at')) {
            Schema::table('executor_services', fn (Blueprint $t) => $t->timestamp('listed_at')->nullable()->index());
        }

        DB::table('executor_services')->whereNull('listed_at')->update(['listed_at' => DB::raw('coalesce(updated_at, created_at, now())')]);
    }

    public function down(): void
    {
        Schema::table('executor_services', fn (Blueprint $t) => $t->dropColumn('listed_at'));
    }
};
