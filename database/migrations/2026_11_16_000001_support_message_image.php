<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Скриншот (изображение) в переписке с поддержкой. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('support_messages', 'image_path')) {
            Schema::table('support_messages', fn (Blueprint $t) => $t->string('image_path')->nullable()->after('body'));
        }
    }

    public function down(): void
    {
        Schema::table('support_messages', fn (Blueprint $t) => $t->dropColumn('image_path'));
    }
};
