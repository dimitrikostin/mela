<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Объявления мела.рф: категории (два уровня), объявления и фото
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('listing_photos');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('categories');

        Schema::create('categories', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('parent_id')->nullable()->index();   // null — раздел, иначе подкатегория
            $t->string('name', 120);
            $t->string('slug', 140)->unique();
            $t->string('icon', 16)->nullable();            // ключ значка из config('mela.icons')
            $t->unsignedInteger('sort')->default(100);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('listings', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->unsignedBigInteger('number')->unique();    // публичный номер объявления
            $t->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $t->foreignUlid('company_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignUlid('category_id')->constrained('categories')->restrictOnDelete();
            $t->foreignUlid('geo_city_id')->nullable()->constrained('geo_cities')->nullOnDelete();
            $t->string('title', 120);
            $t->text('description')->nullable();
            $t->unsignedBigInteger('price')->nullable()->index(); // рубли; null — «Цена договорная»
            $t->unsignedBigInteger('old_price')->nullable();
            $t->string('condition', 8)->nullable();         // new | used
            $t->boolean('delivery')->default(false);        // возможна доставка
            $t->string('status', 12)->default('draft')->index(); // draft | pending | published | rejected | archived
            $t->text('moderation_note')->nullable();
            $t->boolean('is_free')->default(false);          // размещено бесплатно (в пределах месячного лимита)
            $t->timestamp('published_at')->nullable()->index();
            $t->timestamp('expires_at')->nullable()->index();
            $t->unsignedInteger('views')->default(0);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['status', 'category_id', 'geo_city_id']);
        });

        Schema::create('listing_photos', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('listing_id')->constrained()->cascadeOnDelete();
            $t->string('path', 300);
            $t->string('thumb_path', 300)->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_photos');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('categories');
    }
};
