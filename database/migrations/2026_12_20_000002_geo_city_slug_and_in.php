<?php

use App\Support\CityName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Страницы «Работа в городе» (/rabota/{slug}): адрес города латиницей и ручная форма «в городе» (если правило склонения ошиблось)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('geo_cities', function (Blueprint $t) {
            $t->string('slug', 140)->nullable()->unique();
            $t->string('name_in', 140)->nullable(); // «во Владимире»; пусто — по правилам
        });

        $used = [];
        $rows = DB::table('geo_cities as c')->join('geo_regions as r', 'r.id', '=', 'c.geo_region_id')
            ->orderByDesc('c.is_center')->orderBy('c.sort')->orderBy('c.name')->get(['c.id', 'c.name', 'r.name as region']);

        foreach ($rows as $row) {
            $slug = CityName::slug($row->name);
            if (isset($used[$slug])) {
                // Одноимённый город в другом регионе: добавляем регион (первое слово)
                $slug .= '-'.CityName::slug(explode(' ', $row->region)[0]);
                $n = 2;
                $base = $slug;
                while (isset($used[$slug])) {
                    $slug = $base.'-'.$n++;
                }
            }
            $used[$slug] = true;
            DB::table('geo_cities')->where('id', $row->id)->update(['slug' => $slug]);
        }
    }

    public function down(): void
    {
        Schema::table('geo_cities', function (Blueprint $t) {
            $t->dropUnique(['slug']);
            $t->dropColumn(['slug', 'name_in']);
        });
    }
};
