<?php

use App\Support\Themes;
use App\Support\ThemeDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Фиолетовые и золотые темы сайта (повторный запуск безопасен: уже добавленные пропускаются). */
return new class extends Migration
{
    private const SLUGS = ['grape', 'royal', 'iris', 'wisteria', 'lilacwhite', 'purplenight', 'grapenight', 'gold', 'honey', 'champagne', 'goldnight', 'onyxgold', 'redgold', 'redgoldnight', 'lilacgold', 'violetgold', 'greengold', 'navygold', 'whitegold'];

    public function up(): void
    {
        $defaults = ThemeDefaults::all();

        foreach (self::SLUGS as $slug) {
            if (! isset($defaults[$slug]) || DB::table('site_themes')->where('slug', $slug)->exists()) {
                continue;
            }

            $d = $defaults[$slug];

            DB::table('site_themes')->insert([
                'id' => (string) Str::ulid(), 'slug' => $slug, 'name' => $d['name'], 'mode' => $d['mode'],
                'enabled' => true, 'sort' => ((int) DB::table('site_themes')->max('sort')) + 1,
                'vars' => json_encode($d['vars'], JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Themes::bust();
    }

    public function down(): void
    {
        DB::table('site_themes')->whereIn('slug', self::SLUGS)->delete();
        Themes::bust();
    }
};
