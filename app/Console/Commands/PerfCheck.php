<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PerfCheck extends Command
{
    protected $signature = 'perf:check';
    protected $description = 'Проверка настроек, влияющих на скорость под нагрузкой: окружение, кэши, OPcache, PostgreSQL, скорость записи на диск';

    public function handle(): int
    {
        $this->line('<options=bold>Окружение</>');
        $this->row('APP_ENV', config('app.env'), config('app.env') === 'production', 'для боевого и нагрузочного теста APP_ENV=production');
        $this->row('APP_DEBUG', config('app.debug') ? 'true' : 'false', ! config('app.debug'), 'APP_DEBUG=false: в режиме отладки каждый запрос заметно тяжелее');
        $this->row('LOG_LEVEL', (string) config('logging.channels.'.config('logging.default').'.level', env('LOG_LEVEL')), in_array(env('LOG_LEVEL'), ['warning', 'error', 'critical'], true), 'LOG_LEVEL=warning: уровень debug пишет на диск очень много');
        $this->row('SESSION_DRIVER', config('session.driver'), in_array(config('session.driver'), ['file', 'redis', 'memcached', 'cookie'], true), 'database-сессии = запись в базу и fsync на каждый запрос; file или redis быстрее');
        $this->row('CACHE_STORE', config('cache.default'), in_array(config('cache.default'), ['file', 'redis', 'memcached', 'apc'], true), 'database-кэш нагружает базу; file/redis/apc быстрее');
        $this->row('QUEUE_CONNECTION', config('queue.default'), true, '');

        if (in_array('redis', [config('session.driver'), config('cache.default'), config('queue.default')], true)) {
            try {
                $pong = \Illuminate\Support\Facades\Redis::connection('default')->ping();
                $this->row('Redis', 'отвечает ('.config('database.redis.client').')', true, '');
            } catch (\Throwable $e) {
                $this->row('Redis', 'недоступен: '.$e->getMessage(), false, 'проверьте, что redis-server запущен, расширение php-redis установлено (php -m | grep redis) и REDIS_HOST/REDIS_PORT/REDIS_PASSWORD в .env верны');
            }
        }

        $this->line('');
        $this->line('<options=bold>PHP</>');
        $this->row('Версия / SAPI', PHP_VERSION.' / '.PHP_SAPI, PHP_SAPI !== 'cli-server', 'cli-server («php artisan serve») обслуживает один запрос за раз: при 100+ посетителях выстраивается очередь. Нужны nginx + php-fpm (или Octane)');
        $op = extension_loaded('Zend OPcache') && filter_var(ini_get('opcache.enable'), FILTER_VALIDATE_BOOL);
        $this->row('OPcache', $op ? 'включён' : 'выключен', $op, 'без OPcache PHP компилирует код при каждом запросе (в php.ini: opcache.enable=1; для CLI-сервера ещё opcache.enable_cli=1)');
        $this->row('config:cache', app()->configurationIsCached() ? 'да' : 'нет', app()->configurationIsCached(), 'php artisan optimize');
        $this->row('route:cache', app()->routesAreCached() ? 'да' : 'нет', app()->routesAreCached(), 'php artisan optimize');
        $views = count(glob(storage_path('framework/views/*.php')) ?: []);
        $this->row('Скомпилированные шаблоны', (string) $views, $views > 20, 'php artisan view:cache');

        $this->line('');
        $this->line('<options=bold>PostgreSQL</>');

        try {
            $show = fn (string $k) => (string) (DB::selectOne("show {$k}")->{$k} ?? '?');
            $this->row('synchronous_commit', $show('synchronous_commit'), $show('synchronous_commit') !== 'on', 'на медленном диске set synchronous_commit = off: коммиты не ждут fsync (при сбое питания можно потерять последние доли секунды, база остаётся целой)');
            $this->row('fsync', $show('fsync'), true, '');
            $this->row('shared_buffers', $show('shared_buffers'), true, 'ориентир: 25% оперативной памяти сервера БД');
            $this->row('effective_cache_size', $show('effective_cache_size'), true, 'ориентир: 50–75% оперативной памяти');
            $this->row('max_connections', $show('max_connections'), true, 'каждый PHP-процесс держит своё соединение: учитывайте число воркеров');
            $this->row('Активных соединений', (string) DB::selectOne('select count(*) c from pg_stat_activity')->c, true, '');

            $key = 'perf_probe';
            $times = [];
            for ($i = 0; $i < 25; $i++) {
                $t = microtime(true);
                DB::table('site_settings')->upsert([['key' => $key, 'value' => (string) $i, 'created_at' => now(), 'updated_at' => now()]], ['key'], ['value', 'updated_at']);
                $times[] = (microtime(true) - $t) * 1000;
            }
            DB::table('site_settings')->where('key', $key)->delete();
            sort($times);
            $med = $times[(int) (count($times) / 2)];
            $this->row('Запись в базу (25 коммитов), медиана', round($med, 1).' мс; максимум '.round(end($times), 1).' мс', $med < 5, 'больше 5 мс — диск медленный или fsync тормозит; все записи (сессии, логи, визиты) будут упираться в него');
        } catch (\Throwable $e) {
            $this->warn('База недоступна для проверки: '.$e->getMessage());
        }

        $this->line('');
        $this->info('Если почти все строки «ОК», а сайт всё равно тормозит под нагрузкой — смотрите на воркеры PHP-FPM и железо (iostat, vmstat во время теста).');

        return self::SUCCESS;
    }

    private function row(string $name, string $value, bool $ok, string $hint): void
    {
        $this->line(sprintf('  %s %-34s %s', $ok ? '<info>ОК </info>' : '<error>!! </error>', $name, $value));

        if (! $ok && $hint !== '') {
            $this->line('       → '.$hint);
        }
    }
}
