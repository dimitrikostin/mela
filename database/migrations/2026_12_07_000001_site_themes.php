<?php

use App\Support\ThemeDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_themes', function (Blueprint $t) {
            $t->char('id', 26)->primary();
            $t->string('slug', 20)->unique();
            $t->string('name', 60);
            $t->string('mode', 5)->default('light'); // light | dark
            $t->boolean('enabled')->default(false);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->jsonb('vars');
            $t->timestamps();
        });

        $i = 0;
        foreach (ThemeDefaults::all() as $slug => $d) {
            DB::table('site_themes')->insert([
                'id' => (string) Str::ulid(), 'slug' => $slug, 'name' => $d['name'], 'mode' => $d['mode'],
                'enabled' => in_array($slug, ThemeDefaults::ENABLED, true), 'sort' => ++$i,
                'vars' => json_encode($d['vars'], JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_themes');
    }
};
