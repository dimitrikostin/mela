<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // События для статистики: просмотры и переходы на сайт работодателя
        Schema::create('vacancy_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vacancy_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10);                     // view | click
            $t->string('visitor_hash', 64)->nullable(); // хэш IP+UA, сам IP не храним
            $t->string('referer', 255)->nullable();
            $t->timestamp('created_at')->useCurrent();

            $t->index(['vacancy_id', 'type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacancy_events');
    }
};
