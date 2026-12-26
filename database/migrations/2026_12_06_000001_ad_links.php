<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Рекламные ссылки вида https://сайт/?pid=КОД и переходы по ним
        Schema::create('ad_links', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->string('code', 40)->unique();
            $t->string('name', 120);
            $t->string('note', 255)->nullable();
            $t->boolean('is_active')->default(true);
            $t->string('created_by', 40)->nullable();
            $t->timestamps();
        });

        Schema::create('ad_link_clicks', function (Blueprint $t) {
            $t->id();
            $t->foreignUlid('ad_link_id')->constrained('ad_links')->cascadeOnDelete();
            $t->timestamp('clicked_at')->index();
            $t->string('city', 120)->nullable();
            $t->string('region', 120)->nullable();
            $t->string('country_iso', 2)->nullable();
            $t->boolean('is_unique')->default(true); // первый переход этого браузера по этой ссылке
            $t->index(['ad_link_id', 'clicked_at']);
        });

        Schema::table('site_visits', function (Blueprint $t) {
            $t->foreignUlid('ad_link_id')->nullable()->constrained('ad_links')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignUlid('ad_link_id')->nullable()->constrained('ad_links')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('ad_link_id'));
        Schema::table('site_visits', fn (Blueprint $t) => $t->dropConstrainedForeignId('ad_link_id'));
        Schema::dropIfExists('ad_link_clicks');
        Schema::dropIfExists('ad_links');
    }
};
