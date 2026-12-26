<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacancies', function (Blueprint $t) {
            // Публикация, зарезервированная при отправке на модерацию
            $t->foreignId('reserved_credit_id')->nullable()->constrained('publication_credits')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $t) {
            $t->dropConstrainedForeignId('reserved_credit_id');
        });
    }
};
