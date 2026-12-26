<?php

use Database\Seeders\CategorySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Разделы и подкатегории для новой базы
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('categories')->exists()) {
            (new CategorySeeder)->run();
        }
    }

    public function down(): void
    {
    }
};
