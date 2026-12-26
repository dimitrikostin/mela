<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Пользователь сам удалил аккаунт: аккаунт отключён (deleted_at), данные хранятся до решения администратора
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('self_deleted_at')->nullable()->index();
            $t->timestamp('data_exported_at')->nullable();
            $t->unsignedSmallInteger('data_export_count')->default(0);
        });

        // Переписка не должна пропадать у собеседника, когда аккаунт уничтожают: участник становится «удалённым аккаунтом»
        foreach (['customer_id', 'executor_user_id', 'executor_profile_id'] as $col) {
            DB::statement("alter table conversations alter column {$col} drop not null");

            foreach (DB::select(
                "select con.conname from pg_constraint con join pg_attribute a on a.attrelid = con.conrelid and a.attnum = any(con.conkey)
                 where con.contype = 'f' and con.conrelid = 'conversations'::regclass and a.attname = ?", [$col]
            ) as $fk) {
                DB::statement('alter table conversations drop constraint "'.$fk->conname.'"');
            }

            $ref = $col === 'executor_profile_id' ? 'executor_profiles' : 'users';
            DB::statement("alter table conversations add constraint conversations_{$col}_foreign foreign key ({$col}) references {$ref} (id) on delete set null");
        }

        // Журнал уничтоженных аккаунтов: без персональных данных, только для учёта и бухгалтерии
        Schema::create('destroyed_accounts', function (Blueprint $t) {
            $t->char('id', 26)->primary();
            $t->char('user_id', 26)->index();            // бывший id (записей с ним больше нет)
            $t->string('role', 20);
            $t->boolean('had_company')->default(false);
            $t->boolean('had_executor_profile')->default(false);
            $t->timestamp('self_deleted_at')->nullable();
            $t->boolean('data_was_exported')->default(false);
            $t->char('destroyed_by', 26)->nullable();
            $t->timestamp('destroyed_at');
            $t->unsignedBigInteger('paid_kopecks')->default(0);
            $t->unsignedBigInteger('refunded_kopecks')->default(0);
            $t->json('payments')->nullable();            // номер, дата, назначение, суммы — без имени и почты
            $t->text('note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destroyed_accounts');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['self_deleted_at', 'data_exported_at', 'data_export_count']));
    }
};
