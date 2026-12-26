<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('company_type_id')->constrained('company_types');
            $t->foreignId('industry_id')->constrained('industries');

            $t->string('name');
            $t->string('inn', 12)->unique();          // ИНН: 10 (юрлицо) или 12 (ИП) цифр
            $t->string('ogrn', 15)->nullable();
            $t->string('website')->nullable();
            $t->string('contact_email')->nullable();
            $t->string('phone', 32)->nullable();
            $t->text('description')->nullable();       // краткое описание компании
            $t->string('logo_path')->nullable();

            // Ручная проверка юрлица админом
            $t->string('verification_status', 20)->default('pending')->index(); // pending|approved|rejected
            $t->text('verification_note')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();

            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
