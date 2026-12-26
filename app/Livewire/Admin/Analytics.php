<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\Company;
use App\Services\AnalyticsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Аналитика')]
class Analytics extends Component
{
    use RequiresAdmin;

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $group = 'day';

    #[Url]
    public string $companyId = '';

    public function mount(): void
    {
        if ($this->from === '' || $this->to === '') {
            $this->preset('30');
        }
    }

    public function preset(string $key): void
    {
        $this->resetErrorBag();
        $today = now()->startOfDay();
        $company = $this->company();
        $this->to = $today->format('Y-m-d');

        $this->from = match ($key) {
            '7' => $today->copy()->subDays(6)->format('Y-m-d'),
            '90' => $today->copy()->subDays(89)->format('Y-m-d'),
            'year' => $today->copy()->startOfYear()->format('Y-m-d'),
            'all' => app(AnalyticsService::class)->earliest($company)->format('Y-m-d'),
            default => $today->copy()->subDays(29)->format('Y-m-d'),
        };

        $this->group = match ($key) {
            'year', 'all' => 'month',
            '90' => 'week',
            default => 'day',
        };
    }

    private function company(): ?Company
    {
        return \Illuminate\Support\Str::isUlid($this->companyId) ? Company::find($this->companyId) : null;
    }

    public function render(AnalyticsService $analytics)
    {
        $v = Validator::make(['from' => $this->from, 'to' => $this->to, 'group' => $this->group], [
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'group' => 'in:day,week,month',
        ], [
            'from.required' => 'Укажите начало периода.',
            'from.date_format' => 'Начало периода указано неверно.',
            'to.required' => 'Укажите конец периода.',
            'to.date_format' => 'Конец периода указан неверно.',
            'to.after_or_equal' => 'Конец периода не может быть раньше начала.',
            'group.in' => 'Выберите группировку: по дням, неделям или месяцам.',
        ]);

        $this->resetErrorBag();

        if ($v->fails()) {
            // Показываем ошибки, а графики строим за последние 30 дней, пока даты не исправлены
            $this->setErrorBag($v->errors());
            $from = now()->subDays(29)->startOfDay();
            $to = now()->endOfDay();
            $group = 'day';
        } else {
            $from = Carbon::createFromFormat('Y-m-d', $this->from)->startOfDay();
            $to = Carbon::createFromFormat('Y-m-d', $this->to)->endOfDay();
            $group = $this->group;
        }

        $forced = false;
        $days = $from->diffInDays($to);
        if (($group === 'day' && $days > 180) || ($group === 'week' && $days > 1100)) {
            $group = 'month';
            $forced = true;
        }

        $company = $this->company();
        $series = $analytics->series($from, $to, $group, $company);

        return view('livewire.admin.analytics', [
            'summary' => $analytics->summary($from, $to, $company),
            'series' => $series,
            'effectiveGroup' => $group,
            'forced' => $forced,
            'step' => max(1, (int) ceil(count($series) / 10)),
            'company' => $company,
            'companies' => Company::orderBy('name')->get(['id', 'name', 'inn']),
            'vacancies' => $company ? $analytics->vacancyStats($from, $to, $company) : collect(),
        ]);
    }
}
