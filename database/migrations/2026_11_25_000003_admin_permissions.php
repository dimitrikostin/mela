<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('admin_super')->default(false);   // суперадмин: все права, его нельзя понизить
            $t->json('admin_permissions')->nullable();    // права обычного администратора (список ключей)
        });

        // Все существующие администраторы становятся суперадминами
        DB::table('users')->where('role', 'admin')->update(['admin_super' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['admin_super', 'admin_permissions']);
        });
    }
};
