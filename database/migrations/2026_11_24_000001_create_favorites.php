<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $t) {
            $t->id();
            $t->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20);      // vacancy | service | request
            $t->string('item_id', 26);
            $t->timestamps();
            $t->unique(['user_id', 'type', 'item_id']);
            $t->index(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
