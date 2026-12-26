<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\SiteVisit;
use App\Models\Vacancy;
use App\Models\VacancyEvent;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AnalyticsService
{
    public const KEYS = ['visits', 'unique', 'users', 'new', 'pages', 'views', 'viewers', 'clicks', 'placements', 'registrations', 'revenue'];

    public function __construct(private FinanceService $finance)
    {
    }

    /** Итоги за период; уникальные считаются по всему периоду, а не суммой по корзинам. */
    public function summary(Carbon $from, Carbon $to, ?Company $company = null): array
    {
        $visits = $this->visits($from, $to, $company);
        $events = $this->events($from, $to, $company);
        $money = $this->finance->totals($from, $to, $company?->id);

        return [
            'visits' => (clone $visits)->count(),
            'unique' => (clone $visits)->distinct()->count('visitor_id'),
            'users' => (clone $visits)->whereNotNull('user_id')->distinct()->count('user_id'),
            'new' => (clone $visits)->where('is_new', true)->count(),
            'pages' => (int) (clone $visits)->sum('pages'),
            'views' => (clone $events)->where('type', 'view')->count(),
            'viewers' => (clone $events)->where('type', 'view')->distinct()->count('visitor_hash'),
            'clicks' => (clone $events)->where('type', 'click')->count(),
            'placements' => $this->placements($from, $to, $company)->count(),
            'registrations' => $this->registrations($from, $to, $company)->count(),
            'money' => $money,
        ];
    }

    /** @return array<string, array<string, int|string>> ключ корзины => значения */
    public function series(Carbon $from, Carbon $to, string $group, ?Company $company = null): array
    {
        $rows = [];

        $period = match ($group) {
            'month' => CarbonPeriod::create($from->copy()->startOfMonth(), '1 month', $to),
            'week' => CarbonPeriod::create($from->copy()->startOfWeek(), '1 week', $to),
            default => CarbonPeriod::create($from->copy()->startOfDay(), '1 day', $to),
        };

        foreach ($period as $d) {
            $rows[$d->format($group === 'month' ? 'Y-m' : 'Y-m-d')] = [
                'label' => match ($group) {
                    'month' => $d->translatedFormat('M Y'),
                    'week' => $d->format('d.m').'–'.$d->copy()->endOfWeek()->format('d.m'),
                    default => $d->format('d.m'),
                },
            ] + array_fill_keys(self::KEYS, 0);
        }

        $bucket = fn (string $col) => match ($group) {
            'month' => "to_char({$col}, 'YYYY-MM')",
            'week' => "to_char(date_trunc('week', {$col}), 'YYYY-MM-DD')",
            default => "to_char({$col}, 'YYYY-MM-DD')",
        };

        $put = function ($q, array $map, bool $add = false) use (&$rows) {
            foreach ($q as $r) {
                if (! isset($rows[$r->b])) {
                    continue;
                }
                foreach ($map as $key => $col) {
                    $rows[$r->b][$key] = ($add ? $rows[$r->b][$key] : 0) + (int) $r->{$col};
                }
            }
        };

        $put($this->visits($from, $to, $company)
            ->selectRaw($bucket('started_at').' as b, count(*) as visits, count(distinct visitor_id) as uniq,
                count(distinct user_id) as users, sum(case when is_new then 1 else 0 end) as nw, sum(pages) as pages')
            ->groupBy('b')->get(),
            ['visits' => 'visits', 'unique' => 'uniq', 'users' => 'users', 'new' => 'nw', 'pages' => 'pages']);

        $put($this->events($from, $to, $company)->where('type', 'view')
            ->selectRaw($bucket('created_at').' as b, count(*) as views, count(distinct visitor_hash) as viewers')
            ->groupBy('b')->get(), ['views' => 'views', 'viewers' => 'viewers']);

        $put($this->events($from, $to, $company)->where('type', 'click')
            ->selectRaw($bucket('created_at').' as b, count(*) as clicks')->groupBy('b')->get(), ['clicks' => 'clicks']);

        $put($this->placements($from, $to, $company)
            ->selectRaw($bucket('published_at').' as b, count(*) as placements')->groupBy('b')->get(), ['placements' => 'placements']);

        $put($this->registrations($from, $to, $company)
            ->selectRaw($bucket('created_at').' as b, count(*) as registrations')->groupBy('b')->get(), ['registrations' => 'registrations']);

        // Выручка по дням: оплаты минус возвраты (в копейках)
        $payments = Payment::whereIn('status', ['paid', 'partially_refunded', 'refunded'])
            ->when($company, fn ($q) => $q->where('company_id', $company->id))
            ->whereBetween('paid_at', [$from, $to]);
        $put($payments->selectRaw($bucket('paid_at').' as b, sum(amount_kopecks) as s')->groupBy('b')->get(), ['revenue' => 's'], true);

        $refunds = Refund::query()
            ->when($company, fn ($q) => $q->whereIn('payment_id', Payment::where('company_id', $company->id)->select('id')))
            ->whereBetween('created_at', [$from, $to]);
        foreach ($refunds->selectRaw($bucket('created_at').' as b, sum(amount_kopecks) as s')->groupBy('b')->get() as $r) {
            if (isset($rows[$r->b])) {
                $rows[$r->b]['revenue'] -= (int) $r->s;
            }
        }

        return $rows;
    }

    /** Вакансии компании с просмотрами и переходами за период. */
    public function vacancyStats(Carbon $from, Carbon $to, Company $company)
    {
        return Vacancy::withTrashed()->where('company_id', $company->id)
            ->select('vacancies.id', 'vacancies.title', 'vacancies.status', 'vacancies.published_at', 'vacancies.expires_at', 'vacancies.deleted_at')
            ->selectRaw("(select count(*) from vacancy_events e where e.vacancy_id = vacancies.id and e.type = 'view' and e.created_at between ? and ?) as views", [$from, $to])
            ->selectRaw("(select count(distinct e.visitor_hash) from vacancy_events e where e.vacancy_id = vacancies.id and e.type = 'view' and e.created_at between ? and ?) as viewers", [$from, $to])
            ->selectRaw("(select count(*) from vacancy_events e where e.vacancy_id = vacancies.id and e.type = 'click' and e.created_at between ? and ?) as clicks", [$from, $to])
            ->orderByDesc('vacancies.id')
            ->limit(100)->get();
    }

    public function earliest(?Company $company = null): Carbon
    {
        $dates = array_filter([
            $this->visits(null, null, $company)->min('started_at'),
            $company ? $company->created_at->toDateTimeString() : Company::min('created_at'),
            $this->events(null, null, $company)->min('created_at'),
            Payment::when($company, fn ($q) => $q->where('company_id', $company->id))->min('paid_at'),
        ]);

        return $dates ? Carbon::parse(min($dates))->startOfDay() : now()->subDays(29)->startOfDay();
    }

    // --- выборки с учётом выбранной компании ---

    private function visits(?Carbon $from, ?Carbon $to, ?Company $company)
    {
        // Посещения компании — только входы под её аккаунтом: анонимных посетителей к компании не привязать
        return SiteVisit::query()->people()
            ->when($company, fn ($q) => $q->where('user_id', $company->user_id))
            ->when($from, fn ($q) => $q->where('started_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('started_at', '<=', $to));
    }

    private function events(?Carbon $from, ?Carbon $to, ?Company $company)
    {
        return VacancyEvent::query()
            ->when($company, fn ($q) => $q->whereIn('vacancy_id', Vacancy::withTrashed()->where('company_id', $company->id)->select('id')))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to));
    }

    private function placements(Carbon $from, Carbon $to, ?Company $company)
    {
        return Vacancy::withTrashed()->whereBetween('published_at', [$from, $to])
            ->when($company, fn ($q) => $q->where('company_id', $company->id));
    }

    private function registrations(Carbon $from, Carbon $to, ?Company $company)
    {
        return Company::whereBetween('created_at', [$from, $to])
            ->when($company, fn ($q) => $q->where('id', $company->id));
    }
}
