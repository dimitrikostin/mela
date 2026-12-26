<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

/**
 * Показатели сервера для страницы «Сервер» в админке: читает /proc (Linux), PostgreSQL и Redis под правами сайта.
 * Скорости (CPU %, диск, сеть) считаются по разнице с прошлым замером — он хранится в кэше. Ничего не пишет и не меняет.
 */
class ServerStats
{
    /** Префикс ключей кэша для замеров «между двумя вызовами»: у страницы и у фоновой записи истории свои, чтобы не мешали друг другу */
    private static string $prefix = 'srv';

    public static function collect(string $prefix = 'srv'): array
    {
        self::$prefix = $prefix;

        return [
            'at' => now(),
            'cpu' => self::cpu(),
            'mem' => self::mem(),
            'disk' => self::disk(),
            'io' => self::io(),
            'procs' => self::procs(),
            'pg' => self::pg(),
            'redis' => self::redis(),
            'php' => self::php(),
            'app' => self::app(),
        ];
    }

    private static function read(string $file): ?string
    {
        try {
            $s = @file_get_contents($file);

            return $s === false ? null : $s;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Разница с прошлым замером: [значение сейчас, значение раньше, секунд между ними] */
    private static function delta(string $key, array $now): ?array
    {
        $prev = Cache::get(self::$prefix.':'.$key);
        // Слишком короткий промежуток (два замера почти одновременно) — скорость получится случайной: не считаем и прошлый замер не затираем
        if ($prev && microtime(true) - $prev['t'] < 1.0) {
            return null;
        }
        Cache::put(self::$prefix.':'.$key, ['t' => microtime(true), 'v' => $now], 120);
        if (! $prev || microtime(true) - $prev['t'] > 60) {
            return null;
        }

        return [$now, $prev['v'], max(0.001, microtime(true) - $prev['t'])];
    }

    private static function cpu(): array
    {
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : null;
        $cores = null;
        if ($info = self::read('/proc/cpuinfo')) {
            $cores = max(1, preg_match_all('/^processor\s*:/m', $info));
        }
        $pct = null;
        if (($stat = self::read('/proc/stat')) && preg_match('/^cpu\s+(.+)$/m', $stat, $m)) {
            $v = array_map('intval', preg_split('/\s+/', trim($m[1])));
            $idle = ($v[3] ?? 0) + ($v[4] ?? 0);
            $total = array_sum(array_slice($v, 0, 8));
            if ($d = self::delta('cpu', ['idle' => $idle, 'total' => $total])) {
                $dt = $d[0]['total'] - $d[1]['total'];
                $pct = $dt > 0 ? round(100 * (1 - ($d[0]['idle'] - $d[1]['idle']) / $dt), 1) : null;
            }
        }

        return ['load' => $load, 'cores' => $cores, 'pct' => $pct];
    }

    private static function mem(): ?array
    {
        $s = self::read('/proc/meminfo');
        if (! $s) {
            return null;
        }
        $g = fn ($k) => preg_match('/^'.$k.':\s+(\d+)/m', $s, $m) ? (int) $m[1] * 1024 : 0;

        return [
            'total' => $g('MemTotal'), 'available' => $g('MemAvailable'),
            'swap_total' => $g('SwapTotal'), 'swap_free' => $g('SwapFree'),
        ];
    }

    private static function disk(): ?array
    {
        try {
            $path = base_path();

            return ['total' => (int) @disk_total_space($path), 'free' => (int) @disk_free_space($path)];
        } catch (\Throwable) {
            return null;
        }
    }

    /** Чтение/запись диска (КБ/с) и загрузка по /proc/diskstats; сеть по /proc/net/dev */
    private static function io(): array
    {
        $out = ['disks' => [], 'net' => null];
        if ($s = self::read('/proc/diskstats')) {
            $now = [];
            foreach (explode("\n", trim($s)) as $line) {
                $f = preg_split('/\s+/', trim($line));
                if (count($f) < 14 || ! preg_match('/^(sd[a-z]+|vd[a-z]+|xvd[a-z]+|nvme\d+n\d+)$/', $f[2])) {
                    continue;
                }
                $now[$f[2]] = ['r' => (int) $f[5], 'w' => (int) $f[9], 'busy' => (int) $f[12]];
            }
            if ($d = self::delta('disk', $now)) {
                foreach ($d[0] as $dev => $v) {
                    $p = $d[1][$dev] ?? null;
                    if (! $p) {
                        continue;
                    }
                    $out['disks'][$dev] = [
                        'read' => ($v['r'] - $p['r']) * 512 / $d[2],
                        'write' => ($v['w'] - $p['w']) * 512 / $d[2],
                        'util' => min(100, round(($v['busy'] - $p['busy']) / ($d[2] * 10), 1)),
                    ];
                }
            }
        }
        if ($s = self::read('/proc/net/dev')) {
            $rx = $tx = 0;
            foreach (explode("\n", $s) as $line) {
                if (preg_match('/^\s*([\w.-]+):\s*(\d+)(?:\s+\d+){7}\s+(\d+)/', $line, $m) && $m[1] !== 'lo') {
                    $rx += (int) $m[2];
                    $tx += (int) $m[3];
                }
            }
            if ($d = self::delta('net', ['rx' => $rx, 'tx' => $tx])) {
                $out['net'] = ['rx' => ($d[0]['rx'] - $d[1]['rx']) / $d[2], 'tx' => ($d[0]['tx'] - $d[1]['tx']) / $d[2]];
            }
        }

        return $out;
    }

    /** Процессы PHP-FPM, PostgreSQL, Redis, nginx: количество и память (RSS) по /proc/PID/status */
    private static function procs(): ?array
    {
        $dirs = @glob('/proc/[0-9]*', GLOB_ONLYDIR);
        if (! $dirs) {
            return null;
        }
        $groups = ['php-fpm' => '/^php-fpm/', 'postgres' => '/^postgres/', 'redis' => '/^redis/', 'nginx' => '/^nginx/'];
        $out = array_fill_keys(array_keys($groups), ['n' => 0, 'rss' => 0]);
        $pools = [];
        foreach ($dirs as $dir) {
            $st = self::read($dir.'/status');
            if (! $st || ! preg_match('/^Name:\s+(\S+)/m', $st, $nm)) {
                continue;
            }
            foreach ($groups as $g => $re) {
                if (preg_match($re, $nm[1])) {
                    $out[$g]['n']++;
                    $out[$g]['rss'] += preg_match('/^VmRSS:\s+(\d+)/m', $st, $r) ? (int) $r[1] * 1024 : 0;
                    if ($g === 'php-fpm' && ($cmd = self::read($dir.'/cmdline')) && preg_match('/pool\s+(\S+)/', str_replace("\0", ' ', $cmd), $pm)) {
                        $pools[$pm[1]] = ($pools[$pm[1]] ?? 0) + 1;
                    }
                }
            }
        }
        arsort($pools);
        $out['pools'] = $pools;

        return $out;
    }

    private static function pg(): ?array
    {
        try {
            $db = DB::connection()->getDatabaseName();
            $act = DB::selectOne("SELECT count(*) FILTER (WHERE state = 'active') AS active, count(*) AS total,
                count(*) FILTER (WHERE wait_event_type = 'Lock') AS waiting FROM pg_stat_activity WHERE datname = ?", [$db]);
            $max = (int) DB::selectOne("SELECT setting FROM pg_settings WHERE name = 'max_connections'")->setting;
            $size = (int) DB::selectOne('SELECT pg_database_size(?) AS s', [$db])->s;
            $hit = DB::selectOne('SELECT blks_hit, blks_read, xact_commit, xact_rollback, tup_returned, tup_inserted, tup_updated, tup_deleted FROM pg_stat_database WHERE datname = ?', [$db]);
            $long = DB::select("SELECT round(extract(epoch FROM now() - query_start)::numeric, 2) AS sec, left(regexp_replace(query, '\s+', ' ', 'g'), 120) AS q
                FROM pg_stat_activity WHERE datname = ? AND state = 'active' AND pid <> pg_backend_pid() ORDER BY query_start LIMIT 5", [$db]);
            $tps = null;
            if ($d = self::delta('pg', ['x' => (int) $hit->xact_commit + (int) $hit->xact_rollback])) {
                $tps = round(($d[0]['x'] - $d[1]['x']) / $d[2], 1);
            }

            return [
                'db' => $db, 'active' => (int) $act->active, 'total' => (int) $act->total, 'waiting' => (int) $act->waiting, 'max' => $max,
                'size' => $size, 'tps' => $tps,
                'hit' => ($hit->blks_hit + $hit->blks_read) > 0 ? round(100 * $hit->blks_hit / ($hit->blks_hit + $hit->blks_read), 2) : null,
                'long' => $long,
            ];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /** Redis под пользователем сайта: служебные команды (INFO) ему запрещены, поэтому — время ответа на PING */
    private static function redis(): ?array
    {
        try {
            $t = microtime(true);
            Redis::connection()->ping();
            $ms = round((microtime(true) - $t) * 1000, 2);
            $info = null;
            try {
                $i = Redis::connection()->command('info', ['stats']);
                $info = is_array($i) ? $i : null;
            } catch (\Throwable) {
                // нет прав на INFO — это нормально для пользователя сайта
            }

            return ['ping_ms' => $ms, 'info' => $info];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private static function php(): array
    {
        $op = function_exists('opcache_get_status') ? @opcache_get_status(false) : null;

        return [
            'version' => PHP_VERSION,
            'memory_limit' => ini_get('memory_limit'),
            'opcache' => $op ? [
                'on' => (bool) ($op['opcache_enabled'] ?? false),
                'hit' => isset($op['opcache_statistics']['opcache_hit_rate']) ? round($op['opcache_statistics']['opcache_hit_rate'], 1) : null,
                'used' => $op['memory_usage']['used_memory'] ?? null,
                'free' => $op['memory_usage']['free_memory'] ?? null,
                'scripts' => $op['opcache_statistics']['num_cached_scripts'] ?? null,
            ] : null,
            'open_basedir' => (string) ini_get('open_basedir'),
        ];
    }

    private static function app(): array
    {
        $q = null;
        try {
            $q = (int) \Illuminate\Support\Facades\Queue::size();
        } catch (\Throwable) {
        }
        $failed = null;
        try {
            $failed = (int) DB::table('failed_jobs')->count();
        } catch (\Throwable) {
        }
        $errors = null;
        try {
            $errors = (int) DB::table('error_reports')->where('last_seen_at', '>=', now()->subMinutes(15))->count();
        } catch (\Throwable) {
        }

        return ['queue' => $q, 'failed' => $failed, 'errors15' => $errors];
    }

    public static function bytes(?float $b): string
    {
        if ($b === null) {
            return '—';
        }
        $u = ['Б', 'КБ', 'МБ', 'ГБ', 'ТБ'];
        $i = 0;
        while ($b >= 1024 && $i < 4) {
            $b /= 1024;
            $i++;
        }

        return number_format($b, $i ? 1 : 0, ',', ' ').' '.$u[$i];
    }
}
