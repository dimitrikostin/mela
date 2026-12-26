<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\SiteVisit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Живой график трафика: онлайн, просмотры и новые визиты с шагом от одной минуты. */
class TrafficLive extends Component
{
    use RequiresAdmin;

    /** Сколько минут после последнего действия посетитель считается находящимся на сайте. */
    public const WINDOW_MIN = 5;

    public const RANGES = [
        '1m' => ['1 минута', 1],
        '3m' => ['3 минуты', 3],
        '5m' => ['5 минут', 5],
        '15m' => ['15 минут', 15],
        '1h' => ['1 час', 60],
        '6h' => ['6 часов', 360],
        '24h' => ['24 часа', 1440],
        '7d' => ['7 дней', 10080],
        '30d' => ['30 дней', 43200],
        '90d' => ['90 дней', 129600],
    ];

    #[Url(as: 'live')]
    public string $range = '1h';

    public string $cFrom = '';
    public string $cTo = '';

    public function mount(): void
    {
        $this->cFrom = now()->subHours(3)->format('Y-m-d\TH:i');
        $this->cTo = now()->format('Y-m-d\TH:i');
    }

    public function setRange(string $r): void
    {
        $this->range = $r === 'custom' || isset(self::RANGES[$r]) ? $r : '1h';
    }

    /** @return array{0:Carbon,1:Carbon,2:bool} начало, конец, скользит ли окно вместе с текущим временем */
    private function window(): array
    {
        if ($this->range === 'custom') {
            try {
                $from = Carbon::createFromFormat('Y-m-d\TH:i', $this->cFrom);
                $to = Carbon::createFromFormat('Y-m-d\TH:i', $this->cTo);
            } catch (\Throwable) {
                $from = $to = null;
            }

            if ($from && $to && $to->gt($from)) {
                return [$from, $to->min(now()), false];
            }
        }

        $minutes = self::RANGES[$this->range][1] ?? 60;

        return [now()->subMinutes($minutes), now(), true];
    }

    /** Шаг графика в секундах: от минуты до суток, не больше 400 точек. */
    private function step(Carbon $from, Carbon $to): int
    {
        $span = max(60, $from->diffInSeconds($to));
        $step = match (true) {
            $span <= 300 => 10,
            $span <= 2 * 3600 => 60,
            $span <= 12 * 3600 => 300,
            $span <= 2 * 86400 => 900,
            $span <= 14 * 86400 => 3600,
            default => 86400,
        };

        while ($span / $step > 400) {
            $step *= 2;
        }

        return $step;
    }

    private function label(Carbon $t, int $step, bool $multiDay): string
    {
        if ($step < 60) {
            return $t->format('H:i:s');
        }

        return $step >= 86400 ? $t->format('d.m') : ($multiDay ? $t->format('d.m H:i') : $t->format('H:i'));
    }

    public function render()
    {
        [$from, $to] = $this->window();
        $step = $this->step($from, $to);

        // Выравниваем начало по шагу, чтобы подписи были «круглыми»
        $from = match (true) {
            $step >= 86400 => $from->copy()->startOfDay(),
            $step >= 3600 => $from->copy()->startOfHour(),
            $step >= 60 => $from->copy()->startOfMinute()->subMinutes($from->minute % max(1, intdiv($step, 60))),
            default => $from->copy(),
        };

        $n = max(2, (int) ceil($from->diffInSeconds($to) / $step) + 1);
        $fromStr = $from->format('Y-m-d H:i:s');
        $views = array_fill(0, $n, 0);
        $newVisits = array_fill(0, $n, 0);
        $online = array_fill(0, $n, 0);

        // Просмотры и новые визиты — из минутных счётчиков
        $rows = DB::table('traffic_minutes')
            ->whereBetween('minute', [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')])
            ->selectRaw('floor(extract(epoch from (minute - ?::timestamp)) / ?) as bk, sum(views) as v, sum(visits) as nv', [$fromStr, $step])
            ->groupBy('bk')->get();

        foreach ($rows as $r) {
            $i = (int) $r->bk;
            if ($i >= 0 && $i < $n) {
                $views[$i] += (int) $r->v;
                $newVisits[$i] += (int) $r->nv;
            }
        }

        // Онлайн: посетитель на сайте с начала визита и ещё WINDOW_MIN минут после последнего просмотра
        $sets = array_fill(0, $n, []);
        $pad = self::WINDOW_MIN * 60;

        SiteVisit::people()->where('started_at', '<=', $to)->where('last_seen_at', '>=', $from->copy()->subSeconds($pad))
            ->select(['visitor_id', 'started_at', 'last_seen_at'])->limit(100000)->cursor()
            ->each(function ($v) use ($from, $step, $n, $pad, &$sets) {
                $i0 = max(0, (int) floor(($v->started_at->timestamp - $from->timestamp) / $step));
                $i1 = min($n - 1, (int) floor(($v->last_seen_at->timestamp + $pad - $from->timestamp) / $step));

                for ($i = $i0; $i <= $i1; $i++) {
                    $sets[$i][$v->visitor_id] = true;
                }
            });

        foreach ($sets as $i => $set) {
            $online[$i] = count($set);
        }

        $multiDay = $from->toDateString() !== $to->toDateString();
        $labels = [];
        $tips = [];
        for ($i = 0; $i < $n; $i++) {
            $t = $from->copy()->addSeconds($i * $step);
            $labels[] = $this->label($t, $step, $multiDay);
            $tips[] = $step >= 86400 ? $t->format('d.m.Y') : $t->format('d.m.Y H:i').($step > 60 ? '–'.$t->copy()->addSeconds($step)->format('H:i') : '');
        }

        // Сейчас на сайте
        $nowQ = SiteVisit::people()->where('last_seen_at', '>=', now()->subMinutes(self::WINDOW_MIN));
        $nowTotal = (clone $nowQ)->distinct()->count('visitor_id');
        $nowAuth = (clone $nowQ)->whereNotNull('user_id')->distinct()->count('visitor_id');
        $nowCities = (clone $nowQ)
            ->selectRaw("coalesce(city_chosen, city, 'Не определён') as place, count(distinct visitor_id) as people")
            ->groupBy('place')->orderByDesc('people')->limit(8)->get();

        return view('livewire.admin.traffic-live', [
            'ranges' => self::RANGES,
            'labels' => $labels,
            'tips' => $tips,
            'online' => $online,
            'views' => $views,
            'newVisits' => $newVisits,
            'step' => $step,
            'live' => $this->window()[2],
            'nowTotal' => $nowTotal,
            'nowAuth' => $nowAuth,
            'nowCities' => $nowCities,
            'peak' => max($online),
            'sumViews' => array_sum($views),
            'sumNew' => array_sum($newVisits),
            'from' => $from,
            'to' => $to,
        ]);
    }
}
