<?php

namespace App\Services;

use App\Models\Company;
use App\Models\PriorityCredit;
use App\Models\Vacancy;
use App\Models\VacancyBoost;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Приоритетное размещение. Сутки приоритета хранятся в пакете (priority_credits) и применяются к вакансии.
 * В момент начала приоритета вакансия встаёт первой среди приоритетных и затем опускается по мере появления
 * новых приоритетных (ежедневного поднятия нет). Приоритет можно остановить: начатые сутки отработают,
 * остальные вернутся в пакет и будут доступны для других вакансий.
 */
class PriorityService
{
    /** Не меньше стольки дней возвращённые сутки остаются доступными (даже если пакет уже истекал). */
    private const RETURNED_MIN_DAYS = 30;

    public function grant(Company $company, int $days, ?string $paymentId = null): PriorityCredit
    {
        return PriorityCredit::create([
            'company_id' => $company->id,
            'total_days' => $days,
            'used_days' => 0,
            'expires_at' => now()->addMonths((int) config('slonj.pack_months', 12)),
            'payment_id' => $paymentId,
        ]);
    }

    /**
     * Применяет $days суток приоритета из пакета к опубликованной вакансии.
     * Срок не может выходить за срок публикации вакансии (с учётом уже идущего приоритета).
     */
    public function apply(Company $company, Vacancy $vacancy, int $days): VacancyBoost
    {
        if ($vacancy->company_id !== $company->id || ! $vacancy->isPublished()) {
            throw new DomainException('Приоритет можно применить только к опубликованной вакансии.');
        }

        if ($days < 1) {
            throw new DomainException('Укажите, на сколько дней применить приоритет.');
        }

        $min = (int) config('slonj.priority_min_days_left', 5);

        if (! $vacancy->canPrioritize()) {
            throw new DomainException("Приоритет недоступен: до конца публикации осталось меньше {$min} ".trans_choice('день|дня|дней', $min).'.');
        }

        $capacity = $vacancy->boostCapacityDays();

        if ($days > $capacity) {
            throw new DomainException($capacity > 0
                ? "Можно применить не больше {$capacity} ".trans_choice('день|дня|дней', $capacity).'. Также приоритет не может быть дольше срока публикации.'
                : 'Срок публикации вакансии закончится раньше, чем начнётся новый приоритет.');
        }

        return DB::transaction(function () use ($company, $vacancy, $days) {
            $credits = PriorityCredit::where('company_id', $company->id)
                ->whereColumn('used_days', '<', 'total_days')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->orderByRaw('expires_at ASC NULLS LAST')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($credits->sum(fn ($c) => $c->remaining()) < $days) {
                throw new DomainException('В вашем пакете недостаточно дней приоритета. Докупите дни ниже.');
            }

            $left = $days;
            $allocations = [];

            foreach ($credits as $credit) {
                if ($left < 1) {
                    break;
                }

                $take = min($left, $credit->remaining());
                $credit->increment('used_days', $take);
                $allocations[] = ['credit_id' => $credit->id, 'days' => $take];
                $left -= $take;
            }

            $vacancy->refresh();
            $start = ($vacancy->priority_until && $vacancy->priority_until->isFuture()) ? $vacancy->priority_until : now();
            $end = $start->copy()->addDays($days);

            $boost = VacancyBoost::create([
                'vacancy_id' => $vacancy->id,
                'boost_option_id' => null,
                'payment_id' => null,
                'starts_at' => $start,
                'ends_at' => $end,
                'days' => $days,
                'allocations' => $allocations,
            ]);

            $update = ['priority_until' => $end];

            // Новый приоритет встаёт первым среди приоритетных. Продление идущего приоритета место не меняет.
            if ($start->lessThanOrEqualTo(now())) {
                $update['priority_bumped_at'] = now();
            }

            $vacancy->update($update);

            return $boost;
        });
    }

    /**
     * Что произойдёт при остановке приоритета. Не меняет данные.
     *
     * @return array{active:bool, until:?CarbonInterface, kept:int, returned:int}
     */
    public function stopPreview(Vacancy $vacancy, bool $immediate = false): array
    {
        $plan = $this->plan($vacancy, $immediate);

        return [
            'active' => $plan['items']->isNotEmpty(),
            'until' => $plan['until'],
            'kept' => $plan['kept'],
            'returned' => $plan['returned'],
        ];
    }

    /**
     * Останавливает приоритет вакансии. По умолчанию начатые сутки доработают до конца,
     * иначе (вакансию снимают с публикации) приоритет прекращается сразу.
     * Оставшиеся сутки возвращаются в пакет. Возвращает число возвращённых суток.
     */
    public function stop(Vacancy $vacancy, bool $immediate = false, bool $returnAll = false): int
    {
        return DB::transaction(function () use ($vacancy, $immediate, $returnAll) {
            $plan = $this->plan($vacancy, $immediate, true, $returnAll);
            $returned = 0;

            foreach ($plan['items'] as $item) {
                /** @var VacancyBoost $boost */
                $boost = $item['boost'];

                $left = $this->giveBack($boost, $item['unused']);

                // Сутки без «родного» пакета (например, старое применение) возвращаем новым пакетом
                if ($left > 0 && ($company = Company::find($vacancy->company_id))) {
                    $this->grant($company, $left);
                }

                $returned += $item['unused'];

                $boost->update([
                    'days' => $item['consumed'],
                    'ends_at' => $item['ends_at'],
                    'stopped_at' => now(),
                ]);
            }

            $until = $plan['until'];
            $vacancy->forceFill(['priority_until' => ($until && $until->isFuture()) ? $until : null])->save();

            return $returned;
        });
    }

    /**
     * Разбор того, что считать использованным.
     * Начатые сутки считаются использованными целиком; не начатые возвращаются.
     *
     * @return array{items:Collection<int,array>, until:?CarbonInterface, kept:int, returned:int}
     */
    private function plan(Vacancy $vacancy, bool $immediate, bool $lock = false, bool $returnAll = false): array
    {
        $now = now();

        $q = VacancyBoost::where('vacancy_id', $vacancy->id)
            ->whereNull('stopped_at')
            ->where('ends_at', '>', $now)
            ->orderBy('starts_at');

        if ($lock) {
            $q->lockForUpdate();
        }

        $items = collect();
        $until = null;
        $kept = 0;
        $returned = 0;

        foreach ($q->get() as $boost) {
            $days = (int) $boost->days;

            if ($returnAll) {
                // Отмена администратором (применили не к той вакансии или на неверный срок): возвращаются все сутки, приоритет снимается сразу
                $consumed = 0;
                $endsAt = $now;
            } elseif ($boost->starts_at->greaterThanOrEqualTo($now)) {
                // Ещё не начался: возвращается целиком
                $consumed = 0;
                $endsAt = $boost->starts_at;
            } else {
                $consumed = min($days, max(1, (int) ceil($boost->starts_at->diffInSeconds($now) / 86400)));
                $endsAt = $immediate ? $now : $boost->starts_at->copy()->addDays($consumed);
                $until = $endsAt;
            }

            $unused = $days - $consumed;
            $kept += $consumed;
            $returned += $unused;

            $items->push(['boost' => $boost, 'consumed' => $consumed, 'unused' => $unused, 'ends_at' => $endsAt]);
        }

        return ['items' => $items, 'until' => $until, 'kept' => $kept, 'returned' => $returned];
    }

    /** Возвращает сутки в пакеты, из которых они были списаны (с конца). Возвращает число суток, которые вернуть не удалось. */
    private function giveBack(VacancyBoost $boost, int $days): int
    {
        $left = $days;

        foreach (array_reverse((array) $boost->allocations) as $alloc) {
            if ($left < 1) {
                break;
            }

            $credit = PriorityCredit::whereKey($alloc['credit_id'])->lockForUpdate()->first();

            if (! $credit) {
                continue;
            }

            $give = min($left, (int) $alloc['days'], (int) $credit->used_days);

            if ($give < 1) {
                continue;
            }

            $update = ['used_days' => $credit->used_days - $give];
            $minExpiry = now()->addDays(self::RETURNED_MIN_DAYS);

            if ($credit->expires_at && $credit->expires_at->lessThan($minExpiry)) {
                $update['expires_at'] = $minExpiry;
            }

            $credit->update($update);
            $left -= $give;
        }

        return $left;
    }
}
