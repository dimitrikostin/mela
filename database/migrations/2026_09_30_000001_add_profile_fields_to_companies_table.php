<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            $t->string('city', 100)->nullable()->after('website');
            $t->string('address')->nullable()->after('city');
            $t->unsignedSmallInteger('founded_year')->nullable()->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            $t->dropColumn(['city', 'address', 'founded_year']);
        });
    }
};
