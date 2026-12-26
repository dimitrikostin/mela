<?php

namespace App\Services;

use App\Models\Company;
use App\Models\PublicationCredit;
use App\Models\Vacancy;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class CreditService
{
    public function grant(Company $company, string $source, int $total, ?CarbonInterface $expiresAt = null, ?string $paymentId = null, ?string $subscriptionId = null): PublicationCredit
    {
        return PublicationCredit::create([
            'company_id' => $company->id,
            'source' => $source,
            'total' => $total,
            'term_days' => self::currentTermDays(),
            'used' => 0,
            'expires_at' => $expiresAt,
            'payment_id' => $paymentId,
            'subscription_id' => $subscriptionId,
        ]);
    }

    /** Срок размещения вакансии из настроек сейчас (для новых публикаций). */
    public static function currentTermDays(): int
    {
        return max(1, (int) config('slonj.vacancy_days', 21));
    }

    /** Срок, на который даёт размещение эта публикация: запомненный при покупке, иначе текущий. */
    public static function termDaysOf(?string $creditId): int
    {
        $days = $creditId ? (int) PublicationCredit::whereKey($creditId)->value('term_days') : 0;

        return $days > 0 ? $days : self::currentTermDays();
    }

    /** Доступные публикации компании по срокам: [дней => штук], по возрастанию срока. */
    public static function availableByTerm(Company $company): array
    {
        $out = [];
        $rows = PublicationCredit::where('company_id', $company->id)->whereColumn('used', '<', 'total')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get(['total', 'used', 'term_days']);
        foreach ($rows as $c) {
            $d = (int) $c->term_days > 0 ? (int) $c->term_days : self::currentTermDays();
            $out[$d] = ($out[$d] ?? 0) + max(0, $c->total - $c->used);
        }
        ksort($out);

        return array_filter($out);
    }

    /** Сколько бесплатных публикаций сейчас доступно у компании. */
    public function freeAvailable(Company $company): int
    {
        return (int) PublicationCredit::where('company_id', $company->id)->where('source', 'free')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get()->sum(fn ($c) => max(0, $c->total - $c->used));
    }

    /**
     * Ежемесячное пополнение бесплатной публикации: у каждой одобренной компании, независимо от тарифа и подписки.
     * Неиспользованная бесплатная публикация не копится: на начало месяца у компании всегда не больше одной.
     * Один раз за месяц (маркер free_refill_month). Вызывается и по расписанию, и при входе в кабинет,
     * поэтому не зависит от того, работает ли на сервере cron.
     */
    public function refillMonthlyFree(Company $company): bool
    {
        $month = now()->format('Y-m');

        // Ежемесячные бесплатные публикации отключены: бесплатные выдаются один раз при одобрении компании
        if ((int) config('slonj.monthly_free', 0) < 1) {
            return false;
        }

        if ($company->verification_status !== 'approved' || $company->free_refill_month === $month) {
            return false;
        }

        $target = (int) config('slonj.monthly_free', 0);
        $granted = false;

        if (($have = $this->freeAvailable($company)) < $target) {
            $this->grant($company, 'free', $target - $have);
            $granted = true;
        }

        $company->forceFill(['free_refill_month' => $month])->save();

        return $granted;
    }

    /**
     * Списывает одну публикацию. Порядок: подписочные (у кого раньше срок), потом купленные пакеты, бесплатные — в последнюю очередь
     * (запасные: не сгорают и остаются на балансе, пока есть платные).
     */
    public function consume(Company $company): ?PublicationCredit
    {
        return DB::transaction(function () use ($company) {
            $credit = PublicationCredit::where('company_id', $company->id)
                ->whereColumn('used', '<', 'total')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->orderByRaw("CASE source WHEN 'subscription' THEN 1 WHEN 'purchase' THEN 2 WHEN 'free' THEN 3 ELSE 4 END")
                ->orderByRaw('expires_at ASC NULLS LAST')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $credit) {
                return null;
            }

            $credit->increment('used');

            return $credit;
        });
    }

    /**
     * Резервирует публикацию при отправке вакансии на модерацию.
     * Не списывает повторно, если публикация уже зарезервирована или оплаченный период ещё идёт.
     * Сохранение вакансии — на вызывающем коде (внутри общей транзакции).
     */
    public function reserveFor(Vacancy $vacancy): bool
    {
        if (! $vacancy->needsCredit() || $vacancy->reserved_credit_id) {
            return true;
        }

        $credit = $this->consume($vacancy->company);

        if (! $credit) {
            return false;
        }

        $vacancy->reserved_credit_id = $credit->id;

        return true;
    }

    /** Возвращает зарезервированную публикацию (вакансию отклонили или удалили до одобрения). */
    public function releaseFor(Vacancy $vacancy): void
    {
        if (! $vacancy->reserved_credit_id) {
            return;
        }

        DB::transaction(function () use ($vacancy) {
            $credit = PublicationCredit::whereKey($vacancy->reserved_credit_id)->lockForUpdate()->first();

            if ($credit && $credit->used > 0) {
                $credit->decrement('used');
            }

            $vacancy->update(['reserved_credit_id' => null]);
        });
    }

    /** Возвращает публикацию, по которой шло размещение (вакансию сняли вскоре после публикации). */
    public function refundPaid(Vacancy $vacancy): void
    {
        if (! $vacancy->paid_credit_id) {
            return;
        }

        DB::transaction(function () use ($vacancy) {
            $credit = PublicationCredit::whereKey($vacancy->paid_credit_id)->lockForUpdate()->first();

            if ($credit && $credit->used > 0) {
                $credit->decrement('used');
            }
        });
    }
}
