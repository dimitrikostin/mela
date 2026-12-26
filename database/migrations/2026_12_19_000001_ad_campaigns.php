<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Рекламные кампании — группы рекламных ссылок (например, «Telegram, декабрь»)
        Schema::create('ad_campaigns', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->string('name', 120);
            $t->string('note', 255)->nullable();
            $t->timestamps();
        });

        Schema::table('ad_links', function (Blueprint $t) {
            $t->foreignUlid('campaign_id')->nullable()->constrained('ad_campaigns')->nullOnDelete();
            // Когда ссылку выключили: по нему ссылка не показывается в периодах после выключения
            $t->timestamp('deactivated_at')->nullable();
        });

        DB::table('ad_links')->where('is_active', false)->update(['deactivated_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('ad_links', function (Blueprint $t) {
            $t->dropConstrainedForeignId('campaign_id');
            $t->dropColumn('deactivated_at');
        });
        Schema::dropIfExists('ad_campaigns');
    }
};
