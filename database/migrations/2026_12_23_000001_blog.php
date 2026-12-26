<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Блог: разделы и категории (два уровня) и статьи
return new class extends Migration
{
    public function up(): void
    {
        // Таблицы новые: если прошлый запуск упал на середине и что-то оставил — начинаем с чистого листа
        Schema::dropIfExists('blog_posts');
        Schema::dropIfExists('blog_categories');

        Schema::create('blog_categories', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('parent_id')->nullable()->index(); // null — раздел, иначе категория раздела (без внешнего ключа: категории раздела удаляет админка)
            $t->string('name', 120);
            $t->string('slug', 140)->unique();
            $t->unsignedInteger('sort')->default(100);
            $t->timestamps();
        });

        Schema::create('blog_posts', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('blog_category_id')->nullable()->constrained('blog_categories')->nullOnDelete();
            $t->foreignUlid('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title', 200);
            $t->string('slug', 200)->unique();
            $t->longText('body')->nullable();
            $t->string('cover_path', 300)->nullable();
            $t->string('cover_band', 7)->default('#000000');     // цвет подложки под заголовком
            $t->unsignedTinyInteger('cover_band_opacity')->default(55); // прозрачность подложки, %
            $t->string('cover_title_color', 7)->default('#ffffff');
            $t->string('target_path', 200)->nullable();           // связанная страница сайта (/rabota/vladimir)
            $t->string('meta_title', 200)->nullable();
            $t->string('meta_description', 300)->nullable();
            $t->string('meta_keywords', 300)->nullable();
            $t->string('status', 12)->default('draft')->index(); // draft | published
            $t->timestamp('published_at')->nullable()->index();
            $t->unsignedInteger('views_count')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
        Schema::dropIfExists('blog_categories');
    }
};
