<?php

namespace App\Services;

use App\Models\Vacancy;
use App\Models\VacancyEvent;
use Illuminate\Http\Request;

class StatsService
{
    public function record(Vacancy $vacancy, string $type, Request $request): void
    {
        $ua = (string) $request->userAgent();

        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|headless/i', $ua)) {
            return;
        }

        // Не считаем собственные просмотры компании
        $user = $request->user();
        if ($user && ($user->isAdmin() || $user->company?->id === $vacancy->company_id)) {
            return;
        }

        $hash = hash('sha256', $request->ip().'|'.$ua.'|'.config('app.key'));

        $exists = VacancyEvent::where('vacancy_id', $vacancy->id)
            ->where('type', $type)
            ->where('visitor_hash', $hash)
            ->where('created_at', '>', now()->subHour())
            ->exists();

        if ($exists) {
            return;
        }

        VacancyEvent::create([
            'vacancy_id' => $vacancy->id,
            'type' => $type,
            'visitor_hash' => $hash,
            'referer' => mb_substr((string) $request->headers->get('referer'), 0, 255) ?: null,
            'created_at' => now(),
        ]);

        Vacancy::whereKey($vacancy->id)->increment($type === 'view' ? 'views_count' : 'clicks_count');
    }

    /** @return array<int, array{date:string, views:int, clicks:int}> */
    public function daily(iterable $vacancyIds, int $days = 14): array
    {
        return $this->dailyRange($vacancyIds, now()->subDays($days - 1)->startOfDay(), now());
    }

    /** События по дням за период [from, to] включительно. Без вакансий запрос к базе не выполняется. @return array<int, array{date:string, views:int, clicks:int}> */
    public function dailyRange(iterable $vacancyIds, \Illuminate\Support\Carbon $from, \Illuminate\Support\Carbon $to): array
    {
        $ids = collect($vacancyIds)->all();
        $from = $from->copy()->startOfDay();
        $days = (int) $from->diffInDays($to->copy()->startOfDay()) + 1;

        $rows = $ids ? VacancyEvent::whereIn('vacancy_id', $ids)
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to->copy()->addDay()->startOfDay())
            ->selectRaw('date(created_at) as d, type, count(*) as c')
            ->groupBy('d', 'type')
            ->get() : collect();

        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $from->copy()->addDays($i)->format('Y-m-d');
            $out[$day] = ['date' => $day, 'views' => 0, 'clicks' => 0];
        }

        foreach ($rows as $r) {
            $key = (string) $r->d;
            if (isset($out[$key])) {
                $out[$key][$r->type === 'view' ? 'views' : 'clicks'] = (int) $r->c;
            }
        }

        return array_values($out);
    }
}
