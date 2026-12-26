<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Support\ServerStats;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Нагрузка сервера в реальном времени и графики за период (история пишется командой metrics:sample каждые 10 секунд). */
#[Title('Сервер')]
class ServerMonitor extends Component
{
    use RequiresAdmin;

    public const RANGES = ['1m' => '1 мин', '3m' => '3 мин', '5m' => '5 мин', '15m' => '15 мин', '1h' => '1 час', '6h' => '6 часов', '24h' => '24 часа', '7d' => '7 дней', 'custom' => 'Свой период'];

    public bool $live = true;

    #[Url(as: 'r')]
    public string $range = '15m';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    /** @return array{0:Carbon,1:Carbon} */
    private function window(): array
    {
        if ($this->range === 'custom') {
            $to = $this->to !== '' ? rescue(fn () => Carbon::parse($this->to), null, false) : null;
            $from = $this->from !== '' ? rescue(fn () => Carbon::parse($this->from), null, false) : null;
            $to ??= now();
            $from ??= $to->copy()->subHour();
            if ($from->gte($to)) {
                $from = $to->copy()->subMinutes(15);
            }

            return [$from, $to];
        }
        $sec = ['1m' => 60, '3m' => 180, '5m' => 300, '15m' => 900, '1h' => 3600, '6h' => 21600, '24h' => 86400, '7d' => 604800][$this->range] ?? 900;

        return [now()->subSeconds($sec), now()];
    }

    /** Средние значения по интервалам: не больше ~150 точек на график */
    private function series(Carbon $from, Carbon $to): array
    {
        $span = max(60, $to->diffInSeconds($from, true));
        $step = max(10, (int) ceil($span / 150 / 10) * 10);

        try {
            $rows = DB::select("SELECT date_bin(make_interval(secs => ?), at, timestamp '2000-01-01') AS b,
                    avg(cpu) cpu, avg(load1) load1, avg(mem) mem, avg(swap_mb) swap_mb, avg(disk_read) disk_read, avg(disk_write) disk_write,
                    max(disk_util) disk_util, avg(net_rx) net_rx, avg(net_tx) net_tx, max(pg_conn) pg_conn, max(pg_active) pg_active,
                    avg(pg_tps) pg_tps, max(redis_ms) redis_ms, max(fpm) fpm, max(queue) queue
                FROM server_metrics WHERE at BETWEEN ? AND ? GROUP BY b ORDER BY b", [$step, $from, $to]);
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage(), 'rows' => [], 'step' => $step];
        }

        return ['rows' => $rows, 'step' => $step];
    }

    public function render()
    {
        [$from, $to] = $this->window();
        $hist = $this->series($from, $to);

        return view('livewire.admin.server-monitor', [
            's' => ServerStats::collect(),
            // не 'from'/'to': так называются публичные свойства (строки из полей), Livewire отдаёт в шаблон их
            'wFrom' => $from, 'wTo' => $to,
            'hist' => $hist,
            // живое обновление графиков — только для «последних N минут/часов», не для выбранного вручную периода
            'poll' => $this->live && $this->range !== 'custom',
        ]);
    }
}
