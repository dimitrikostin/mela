<?php

use App\Support\Themes;
use App\Support\ThemeDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * На сайте остаются две темы: «Неон» (светлая, по умолчанию) и «Неон тёмная». Остальные удаляются,
 * цвета обеих берутся из ThemeDefaults (редактор тем из админки убран). Кнопка выбора темы включена.
 */
return new class extends Migration
{
    private const KEEP = ['neon' => 1, 'neonnight' => 2];

    public function up(): void
    {
        $defaults = ThemeDefaults::all();

        DB::table('site_themes')->whereNotIn('slug', array_keys(self::KEEP))->delete();

        foreach (self::KEEP as $slug => $sort) {
            $d = $defaults[$slug];
            $row = ['name' => $d['name'], 'mode' => $d['mode'], 'enabled' => true, 'sort' => $sort,
                'vars' => json_encode($d['vars'], JSON_UNESCAPED_UNICODE), 'updated_at' => now()];

            DB::table('site_themes')->where('slug', $slug)->exists()
                ? DB::table('site_themes')->where('slug', $slug)->update($row)
                : DB::table('site_themes')->insert($row + ['id' => (string) Str::ulid(), 'slug' => $slug, 'created_at' => now()]);
        }

        DB::table('site_settings')->upsert([['key' => 'theme_picker', 'value' => '1', 'created_at' => now(), 'updated_at' => now()]], ['key'], ['value', 'updated_at']);

        Themes::bust();
        \Illuminate\Support\Facades\Cache::forget('site_settings.all');
    }

    public function down(): void
    {
        // Удалённые темы можно вернуть из ThemeDefaults вручную
    }
};
