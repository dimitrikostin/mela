<?php

namespace App\Console\Commands;

use App\Support\ServerStats;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Записывает замер нагрузки сервера для графиков на странице «Сервер». Запускается планировщиком каждые 10 секунд. */
class MetricsSample extends Command
{
    protected $signature = 'metrics:sample';
    protected $description = 'Замер нагрузки сервера (CPU, память, диск, сеть, PostgreSQL, Redis) в историю';

    public function handle(): int
    {
        if (! config('slonj.server_metrics.enabled', true)) {
            return self::SUCCESS;
        }

        // Два запуска подряд (стык минут у планировщика): второй замер через доли секунды даёт на графике
        // ложный ноль скорости сети и транзакций, а следующий — всплеск. Такой повтор пропускаем.
        $last = DB::table('server_metrics')->max('at');
        if ($last && now()->diffInSeconds(\Illuminate\Support\Carbon::parse($last), true) < 5) {
            return self::SUCCESS;
        }

        $s = ServerStats::collect('srvbg');
        $mem = $s['mem'];
        $disks = collect($s['io']['disks']);
        $pg = isset($s['pg']['error']) ? [] : (array) $s['pg'];

        DB::table('server_metrics')->insert([
            'at' => now(),
            'cpu' => $s['cpu']['pct'],
            'load1' => $s['cpu']['load'][0] ?? null,
            'mem' => $mem && $mem['total'] ? round(100 * ($mem['total'] - $mem['available']) / $mem['total'], 1) : null,
            'swap_mb' => $mem ? round(($mem['swap_total'] - $mem['swap_free']) / 1048576, 1) : null,
            'disk_read' => $disks->isNotEmpty() ? round($disks->sum('read') / 1024, 1) : null,
            'disk_write' => $disks->isNotEmpty() ? round($disks->sum('write') / 1024, 1) : null,
            'disk_util' => $disks->isNotEmpty() ? $disks->max('util') : null,
            'net_rx' => $s['io']['net'] ? round($s['io']['net']['rx'] / 1024, 1) : null,
            'net_tx' => $s['io']['net'] ? round($s['io']['net']['tx'] / 1024, 1) : null,
            'pg_conn' => $pg['total'] ?? null,
            'pg_active' => $pg['active'] ?? null,
            'pg_tps' => $pg['tps'] ?? null,
            'redis_ms' => $s['redis']['ping_ms'] ?? null,
            'fpm' => $s['procs']['php-fpm']['n'] ?? null,
            'queue' => $s['app']['queue'],
        ]);

        // Раз в час чистим старое
        if (now()->minute === 0 && now()->second < 10) {
            DB::table('server_metrics')->where('at', '<', now()->subDays((int) config('slonj.server_metrics.keep_days', 7)))->delete();
        }

        return self::SUCCESS;
    }
}
