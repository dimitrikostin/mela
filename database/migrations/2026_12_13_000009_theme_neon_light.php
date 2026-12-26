<?php

use App\Support\Themes;
use App\Support\ThemeDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Тема «Неон»: светлая страница, приглушённая зелёно-сиреневая шапка (обновляет тему, если она уже добавлена в прежних цветах). */
return new class extends Migration
{
    private const SLUGS = ['neon'];


    public function up(): void
    {
        $defaults = ThemeDefaults::all();

        foreach (self::SLUGS as $slug) {
            if (! isset($defaults[$slug])) {
                continue;
            }
            if (DB::table('site_themes')->where('slug', $slug)->exists()) {
                DB::table('site_themes')->where('slug', $slug)
                    ->where(fn ($q) => $q->where('mode', 'dark')->orWhere('vars', 'like', '%#6a1fd1%'))
                    ->update(['mode' => $defaults[$slug]['mode'], 'vars' => json_encode($defaults[$slug]['vars'], JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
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
        Themes::bust();
    }
};
