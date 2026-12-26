<?php

namespace App\Models;

use App\Support\UserAgent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Запросы ботов, скриптов и подозрительных клиентов: одна строка на пару «IP + User-Agent». */
class BotAgent extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime', 'ua_new' => 'boolean'];
    }

    /**
     * Запись не чаще раза в 30 секунд на пару IP+UA: между записями запросы копятся в кэше,
     * чтобы бот, присылающий сотни запросов, не нагружал базу.
     */
    public static function record(Request $request, array $cls, int $status): void
    {
        $ip = (string) $request->ip();
        // Запросы самого сервера (проверка после деплоя, мониторинг, cron) — не боты, в журнал не пишем
        if (in_array($ip, ['127.0.0.1', '::1'], true)) {
            return;
        }
        $ua = Str::limit(trim((string) $request->userAgent()), 400, '');
        $hash = sha1($ua);
        $key = 'bh:'.sha1($ip.'|'.$hash);
        $store = Cache::store(config('cache.default') === 'database' ? 'file' : null);

        $store->add($key.':n', 0, 3600);
        $n = (int) $store->increment($key.':n');

        if (! $store->add($key.':w', 1, 30)) {
            return;
        }
        $store->put($key.':n', 0, 3600);

        $now = now();
        $last = [
            'last_method' => substr($request->method(), 0, 8),
            'last_path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 255),
            'last_status' => $status,
            'last_seen_at' => $now,
        ];

        $updated = static::where('ip', $ip)->where('ua_hash', $hash)->update($last + ['hits' => DB::raw('hits + '.max(1, $n))]);
        if ($updated) {
            return;
        }

        $geo = config('slonj.ip_city.enabled') ? IpCity::lookup($ip) : null;
        try {
            static::create($last + [
                'ip' => $ip,
                'ua_hash' => $hash,
                'user_agent' => $ua !== '' ? $ua : null,
                'kind' => $cls['kind'],
                'name' => $cls['name'] ? mb_substr($cls['name'], 0, 40) : null,
                'reason' => $cls['reason'] ? mb_substr($cls['reason'], 0, 60) : null,
                'ua_new' => ! static::where('ua_hash', $hash)->exists(),
                'hits' => max(1, $n),
                'city' => $geo?->city,
                'country_iso' => $geo?->country_iso,
                'first_seen_at' => $now,
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            // параллельный запрос успел создать строку — ничего страшного
        }
    }

    public function kindLabel(): string
    {
        return UserAgent::KINDS[$this->kind] ?? $this->kind;
    }
}
