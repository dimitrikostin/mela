<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Фото к заявке. Заказчик загружает их без права удаления (чтобы нельзя было подменить описание после откликов); убрать фото может администратор. */
    public function up(): void
    {
        Schema::create('service_request_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_request_id')->constrained('service_requests')->cascadeOnDelete();
            $t->string('image_path');
            $t->string('thumb_path');
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_photos');
    }
};
