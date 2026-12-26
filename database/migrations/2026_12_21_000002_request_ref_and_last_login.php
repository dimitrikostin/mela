<?php

use App\Support\RefCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Ref-номер заявок (как у вакансий и услуг) и время последнего входа пользователя (список «Пользователи» в админке)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', fn (Blueprint $b) => $b->string('ref', 8)->nullable()->unique());
        DB::table('service_requests')->whereNull('ref')->orderBy('id')->pluck('id')
            ->each(fn ($id) => DB::table('service_requests')->where('id', $id)->update(['ref' => RefCode::make()]));

        Schema::table('users', fn (Blueprint $b) => $b->timestamp('last_login_at')->nullable()->index());
        // Прошлые входы — из журнала доступа
        DB::statement("update users u set last_login_at = l.at from (select user_id, max(created_at) as at from access_logs where event = 'login.ok' and user_id is not null group by user_id) l where l.user_id = u.id");
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $b) {
            $b->dropUnique(['ref']);
            $b->dropColumn('ref');
        });
        Schema::table('users', function (Blueprint $b) {
            $b->dropIndex(['last_login_at']);
            $b->dropColumn('last_login_at');
        });
    }
};
