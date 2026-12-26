<?php

namespace App\Console\Commands;

use App\LoadTest\Seeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LoadTestPurge extends Command
{
    protected $signature = 'loadtest:purge {--force} {--keep-logs : не трогать посещения, журналы и уведомления админу за время теста}';
    protected $description = 'Откат нагрузочного теста: удаляет тестовых пользователей с данными, а также посещения, журналы и уведомления админу, появившиеся с начала теста';

    public function handle(): int
    {
        if (! config('loadtest.enabled')) {
            $this->error('Нагрузочный режим выключен.');

            return self::FAILURE;
        }

        $marker = storage_path('app/loadtest-started.txt');
        $since = is_file($marker) ? \Illuminate\Support\Carbon::parse(trim((string) file_get_contents($marker))) : null;
        $keep = (bool) $this->option('keep-logs') || ! $since;

        if (! $this->option('force') && ! $this->confirm('Удалить всех пользователей @'.config('loadtest.domain').' и их данные'.($keep ? '?' : ', а также посещения, журналы и уведомления админу с '.$since->format('d.m.Y H:i').'?'))) {
            return self::FAILURE;
        }

        $this->info('Удалено пользователей: '.Seeder::purge());

        if (! $keep) {
            // Побочный след теста. Таблицы и поля времени разные, поэтому список явный.
            $targets = [
                'site_visits' => 'started_at', 'traffic_minutes' => 'minute', 'access_logs' => 'created_at',
                'error_reports' => 'first_seen_at', 'admin_notifications' => 'created_at', 'admin_audit_logs' => 'created_at',
                'user_notifications' => 'created_at', 'company_notifications' => 'created_at',
            ];

            foreach ($targets as $table => $col) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $col)) {
                    $this->line("  {$table}: ".DB::table($table)->where($col, '>=', $since)->delete());
                }
            }
        }

        foreach ([$marker, storage_path('app/loadtest-users.csv')] as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }

        $this->info('Готово. Не забудьте выключить LOADTEST_ENABLED и «Тестовый режим» в админке.');

        return self::SUCCESS;
    }
}
