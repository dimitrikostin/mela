<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneAccessLog extends Command
{
    protected $signature = 'access-log:prune {--months=12}';
    protected $description = 'Удаляет записи журнала доступа старше срока хранения (по умолчанию 12 месяцев) и просроченные коды и доверенные браузеры';

    public function handle(): int
    {
        $n = DB::table('access_logs')->where('created_at', '<', now()->subMonths((int) $this->option('months')))->delete();
        DB::table('login_codes')->where('expires_at', '<', now()->subDay())->delete();
        DB::table('trusted_devices')->where('expires_at', '<', now())->delete();
        DB::table('ip_cities')->where('forced', false)->where('updated_at', '<', now()->subMonths((int) config('slonj.ip_city.keep_months', 12)))->delete();
        // Сведения об уничтоженных аккаунтах (платежи, согласия, заявления на возврат) хранятся 5 лет
        DB::table('destroyed_accounts')->where('destroyed_at', '<', now()->subYears(5))->delete();
        // Боты и скрипты: IP и User-Agent хранятся 90 дней с последнего запроса
        if (\Illuminate\Support\Facades\Schema::hasTable('bot_agents')) {
            DB::table('bot_agents')->where('last_seen_at', '<', now()->subDays((int) config('slonj.bots.keep_days', 90)))->delete();
        }
        DB::table('traffic_minutes')->where('minute', '<', now()->subMonths(13))->delete();
        $this->info("Удалено записей журнала: {$n}");

        return self::SUCCESS;
    }
}
