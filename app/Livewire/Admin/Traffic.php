<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\BotAgent;
use App\Models\SiteVisit;
use App\Support\UserAgent;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Трафик')]
class Traffic extends Component
{
    use RequiresAdmin;

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    /** cities | regions | chosen | devices | visits | bots */
    #[Url]
    public string $tab = 'cities';

    /** all | new | returning */
    #[Url]
    public string $who = 'all';

    /** people — браузер подтвердил визит скриптом; all — все визиты из браузеров (включая старые, до проверки) */
    #[Url]
    public string $real = 'people';

    /** Вкладка ботов: all | bot | script | suspicious */
    #[Url]
    public string $botKind = 'all';

    #[Url]
    public string $botQ = '';

    /** Вкладка «Устройства»: город по IP ('' — все) */
    #[Url]
    public string $devCity = '';

    public function mount(): void
    {
        $this->from = $this->from ?: now()->subDays(29)->format('Y-m-d');
        $this->to = $this->to ?: now()->format('Y-m-d');
    }

    public function preset(int $days): void
    {
        $this->to = now()->format('Y-m-d');
        $this->from = now()->subDays($days - 1)->format('Y-m-d');
    }

    public function render()
    {
        try {
            $from = Carbon::createFromFormat('Y-m-d', $this->from)->startOfDay();
            $to = Carbon::createFromFormat('Y-m-d', $this->to)->endOfDay();
        } catch (\Throwable) {
            $from = now()->subDays(29)->startOfDay();
            $to = now()->endOfDay();
        }

        $base = fn () => SiteVisit::whereBetween('started_at', [$from, $to])
            ->when($this->real === 'people', fn ($q) => $q->where('js_ok', true))
            ->when($this->who === 'new', fn ($q) => $q->where('is_new', true))
            ->when($this->who === 'returning', fn ($q) => $q->where('is_new', false));

        $agg = 'count(*) as visits, count(distinct visitor_id) as visitors, '
            .'sum(case when is_new then 1 else 0 end) as new_visits, '
            .'sum(case when is_new then 0 else 1 end) as return_visits, sum(pages) as pages, '
            ."sum(case when device = 'desktop' then 1 else 0 end) as d_desktop, sum(case when device = 'mobile' then 1 else 0 end) as d_mobile, "
            ."sum(case when device = 'tablet' then 1 else 0 end) as d_tablet";

        $totals = (clone $base())->selectRaw($agg)->first();
        $rows = collect();
        $recent = collect();
        $devices = [];
        $devCities = [];
        $bots = collect();
        $botTotals = BotAgent::where('last_seen_at', '>=', $from)->where('first_seen_at', '<=', $to)
            ->selectRaw("count(*) as agents, count(distinct ip) as ips, coalesce(sum(hits),0) as hits, sum(case when ua_new then 1 else 0 end) as new_ua, "
                ."sum(case when kind='bot' then 1 else 0 end) as bots, sum(case when kind='script' then 1 else 0 end) as scripts, sum(case when kind='suspicious' then 1 else 0 end) as suspicious")
            ->first();
        $unconfirmed = (int) SiteVisit::whereBetween('started_at', [$from, $to])->where('js_ok', false)->count();

        if ($this->tab === 'regions') {
            $rows = $base()->selectRaw("coalesce(region, 'Не определён') as place, $agg")->groupBy('place')->orderByDesc('visits')->limit(200)->get();
        } elseif ($this->tab === 'chosen') {
            $rows = $base()->selectRaw("coalesce(city_chosen, 'Не указан') as place, $agg")->groupBy('place')->orderByDesc('visits')->limit(200)->get();
        } elseif ($this->tab === 'devices') {
            $devCities = $base()->whereNotNull('city')->selectRaw('city, count(*) as n')->groupBy('city')->orderByDesc('n')->limit(100)->pluck('city')->all();
            $cityFilter = fn ($q) => $q->when($this->devCity === '-', fn ($w) => $w->whereNull('city'))
                ->when($this->devCity !== '' && $this->devCity !== '-', fn ($w) => $w->where('city', $this->devCity));
            foreach (['device' => 'Устройство', 'vendor' => 'Производитель', 'os' => 'Система', 'browser' => 'Браузер'] as $col => $label) {
                $devices[$label] = $base()->tap($cityFilter)->selectRaw("coalesce($col, 'Не известно') as place, $agg")->groupBy('place')->orderByDesc('visits')->limit(30)->get()
                    ->each(fn ($r) => $r->place = $col === 'device' ? (UserAgent::DEVICES[$r->place] ?? $r->place) : $r->place);
            }
        } elseif ($this->tab === 'bots') {
            $q = trim($this->botQ);
            $bots = BotAgent::where('last_seen_at', '>=', $from)->where('first_seen_at', '<=', $to)
                ->when(isset(UserAgent::KINDS[$this->botKind]) && $this->botKind !== 'human', fn ($w) => $w->where('kind', $this->botKind))
                ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('ip', 'like', '%'.$q.'%')->orWhere('user_agent', 'ilike', '%'.$q.'%')->orWhere('name', 'ilike', '%'.$q.'%')))
                ->orderByDesc('last_seen_at')->limit(300)->get();
        } elseif ($this->tab === 'visits') {
            $recent = $base()->with('user:id,name,email')->orderByDesc('started_at')->limit(150)->get();
        } else {
            $rows = $base()->selectRaw("coalesce(city, 'Не определён') as place, max(region) as place_region, $agg")->groupBy('place')->orderByDesc('visits')->limit(200)->get();
        }

        return view('livewire.admin.traffic', compact('totals', 'rows', 'recent', 'devices', 'devCities', 'bots', 'botTotals', 'unconfirmed'));
    }
}
