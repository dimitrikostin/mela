<?php

use App\Support\Themes;
use App\Support\ThemeDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('site_themes')->where('slug', 'tropic')->exists()) {
            return;
        }

        $d = ThemeDefaults::all()['tropic'];

        DB::table('site_themes')->insert([
            'id' => (string) Str::ulid(), 'slug' => 'tropic', 'name' => $d['name'], 'mode' => $d['mode'],
            'enabled' => true, 'sort' => ((int) DB::table('site_themes')->max('sort')) + 1,
            'vars' => json_encode($d['vars'], JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now(),
        ]);

        Themes::bust();
    }

    public function down(): void
    {
        DB::table('site_themes')->where('slug', 'tropic')->delete();
        Themes::bust();
    }
};
