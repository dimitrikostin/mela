<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FlushTraffic extends Command
{
    protected $signature = 'traffic:flush';
    protected $description = 'Переносит накопленные просмотры и визиты по минутам из файлового кэша в таблицу traffic_minutes';

    public function handle(): int
    {
        $this->info('Сброшено минут: '.self::flush());

        return self::SUCCESS;
    }

    /** Переносит завершённые минуты (и текущую тоже: добавится к ней при следующем сбросе). Возвращает число записанных минут. */
    public static function flush(): int
    {
        $store = Cache::store(config('cache.default') === 'database' ? 'file' : null);
        $done = 0;

        for ($i = 0; $i <= 20; $i++) {
            $m = now()->startOfMinute()->subMinutes($i);
            $key = $m->format('YmdHi');
            $views = (int) $store->pull("tm:{$key}:v");
            $visits = (int) $store->pull("tm:{$key}:n");

            if ($views === 0 && $visits === 0) {
                continue;
            }

            DB::statement(
                'insert into traffic_minutes (minute, views, visits) values (?, ?, ?) '
                .'on conflict (minute) do update set views = traffic_minutes.views + excluded.views, visits = traffic_minutes.visits + excluded.visits',
                [$m->format('Y-m-d H:i:s'), $views, $visits]
            );
            $done++;
        }

        return $done;
    }
}
