<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->string('title', 120);
            $table->string('slug', 140);
            $table->text('description');
            $table->decimal('price', 14, 2)->nullable(); // null = договорная
            $table->string('currency', 3)->default('RUB');
            $table->string('condition', 16)->nullable(); // new | used
            $table->string('phone', 32)->nullable();
            $table->boolean('delivery')->default(false); // «Возможна доставка» (как Kufar Доставка)
            $table->string('status', 16)->default('active'); // active | archived
            $table->unsignedInteger('views')->default(0);
            $table->timestamp('bumped_at')->useCurrent();
            $table->timestamp('promoted_until')->nullable();
            $table->timestamp('vip_until')->nullable();
            $table->timestamps();

            $table->index(['status', 'city_id', 'category_id', 'bumped_at']);
            $table->index(['status', 'promoted_until']);
            $table->index(['status', 'vip_until']);
        });

        // Полнотекстовый поиск PostgreSQL (русская морфология) — функциональный GIN-индекс.
        // Колонку tsvector не храним: она раздувала бы каждый SELECT *. Выражение = Listing::TSV.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX listings_search_idx ON listings USING GIN (('.\App\Models\Listing::TSV.'))');
            // Ускоряет ILIKE по заголовку (подстрока, опечатки в окончаниях)
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
            DB::statement('CREATE INDEX listings_title_trgm_idx ON listings USING GIN (title gin_trgm_ops)');
        }

        Schema::create('listing_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('base');                       // listings/{id}/{ulid} — без суффикса размера
            $table->jsonb('variants')->nullable();          // {"lg":1600,"md":960,"sm":480}
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->string('color', 7)->nullable();         // средний цвет для заглушки
            $table->string('status', 12)->default('pending'); // pending | ready | failed
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['listing_id', 'status', 'position']);
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'listing_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id(); // используется как InvId в Robokassa
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->string('package', 32);
            $table->decimal('amount', 12, 2);
            $table->string('status', 16)->default('pending'); // pending | paid | failed
            $table->string('provider', 32)->default('robokassa');
            $table->jsonb('payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('listing_images');
        Schema::dropIfExists('listings');
    }
};
