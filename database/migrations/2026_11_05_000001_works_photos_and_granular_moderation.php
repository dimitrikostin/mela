<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('executor_work_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('executor_work_id')->constrained('executor_works')->cascadeOnDelete();
            $t->string('image_path');
            $t->string('thumb_path');
            $t->string('moderation_status', 20)->default('pending'); // pending|approved|rejected
            $t->string('moderation_note', 500)->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
            $t->index(['executor_work_id', 'moderation_status']);
        });

        Schema::table('executor_works', function (Blueprint $t) {
            $t->string('moderation_status', 20)->default('approved')->after('description'); // pending|approved|rejected
            $t->string('moderation_note', 500)->nullable()->after('moderation_status');
            $t->string('pending_title', 150)->nullable()->after('moderation_note');       // правка названия на проверке
            $t->text('pending_description')->nullable()->after('pending_title');
            $t->boolean('has_pending_text')->default(false)->after('pending_description');
        });

        // Работы, загруженные в 0.25.0, были опубликованы: переносим их фото как одобренные
        foreach (DB::table('executor_works')->get() as $w) {
            DB::table('executor_work_photos')->insert([
                'executor_work_id' => $w->id, 'image_path' => $w->image_path, 'thumb_path' => $w->thumb_path,
                'moderation_status' => 'approved', 'sort' => 0, 'created_at' => $w->created_at, 'updated_at' => $w->updated_at,
            ]);
        }

        Schema::table('executor_works', function (Blueprint $t) {
            $t->dropColumn(['image_path', 'thumb_path']);
        });

        // Что именно изменено в профиле и ждёт проверки: {"about": {"prev": "..."}, "photo": {}, ...}
        Schema::table('executor_profiles', function (Blueprint $t) {
            $t->json('review_changes')->nullable()->after('needs_review');
            $t->string('moderation_notice', 500)->nullable()->after('review_changes'); // что администратор вернул и почему
        });
    }

    public function down(): void
    {
        Schema::table('executor_profiles', fn (Blueprint $t) => $t->dropColumn(['review_changes', 'moderation_notice']));
        Schema::table('executor_works', function (Blueprint $t) {
            $t->string('image_path')->nullable();
            $t->string('thumb_path')->nullable();
        });
        Schema::dropIfExists('executor_work_photos');
        Schema::table('executor_works', fn (Blueprint $t) => $t->dropColumn(['moderation_status', 'moderation_note', 'pending_title', 'pending_description', 'has_pending_text']));
    }
};
