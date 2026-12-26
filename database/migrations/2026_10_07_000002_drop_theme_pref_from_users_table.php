<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // В 0.17.0 здесь добавлялось поле users.theme_pref; оформление теперь хранится только в cookie браузера.
    public function up(): void
    {
        if (Schema::hasColumn('users', 'theme_pref')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('theme_pref'));
        }
    }

    public function down(): void
    {
        //
    }
};
