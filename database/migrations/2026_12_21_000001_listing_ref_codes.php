<?php

use App\Support\RefCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Ref-номер вакансий и услуг (8 знаков, справочный, виден только владельцу в кабинете); существующим — присваиваем
return new class extends Migration
{
    public function up(): void
    {
        foreach (['vacancies', 'executor_services'] as $t) {
            Schema::table($t, fn (Blueprint $b) => $b->string('ref', 8)->nullable()->unique());
        }

        foreach (['vacancies', 'executor_services'] as $t) {
            DB::table($t)->whereNull('ref')->orderBy('id')->pluck('id')
                ->each(fn ($id) => DB::table($t)->where('id', $id)->update(['ref' => RefCode::make()]));
        }
    }

    public function down(): void
    {
        foreach (['vacancies', 'executor_services'] as $t) {
            Schema::table($t, function (Blueprint $b) {
                $b->dropUnique(['ref']);
                $b->dropColumn('ref');
            });
        }
    }
};
