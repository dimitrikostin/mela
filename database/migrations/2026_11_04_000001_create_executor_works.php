<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('executor_work_sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('executor_profile_id')->constrained()->cascadeOnDelete();
            $t->string('title', 100);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('executor_works', function (Blueprint $t) {
            $t->id();
            $t->foreignId('executor_profile_id')->constrained()->cascadeOnDelete();
            $t->foreignId('executor_work_section_id')->nullable()->constrained('executor_work_sections')->nullOnDelete();
            $t->foreignId('executor_service_id')->nullable()->constrained('executor_services')->nullOnDelete();
            $t->string('title', 150);
            $t->text('description')->nullable();
            $t->string('image_path');
            $t->string('thumb_path');
            $t->boolean('is_hidden')->default(false);
            $t->string('hidden_reason', 500)->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
            $t->index(['executor_profile_id', 'is_hidden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('executor_works');
        Schema::dropIfExists('executor_work_sections');
    }
};
