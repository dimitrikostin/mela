<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\Company;
use App\Models\User;
use App\Models\Vacancy;
use DomainException;
use Illuminate\Support\Facades\DB;

class ModerationService
{
    public function __construct(
        private CreditService $credits,
        private NotificationService $notes,
    ) {
    }

    public function approveCompany(Company $company, User $admin): void
    {
        if (! $company->user?->hasVerifiedEmail()) {
            throw new DomainException('Пользователь ещё не подтвердил email — подтверждать компанию рано.');
        }

        $company->update([
            'verification_status' => 'approved',
            'verification_note' => null,
            'verified_at' => now(),
            'verified_by' => $admin->id,
        ]);

        // Бесплатные публикации выдаём один раз
        $firstTime = ! $company->credits()->where('source', 'free')->exists();
        if ($firstTime) {
            $this->credits->grant($company, 'free', (int) config('slonj.free_vacancies', 2), now()->addMonths((int) config('slonj.free_expire_months', 12)));
            $company->forceFill(['free_refill_month' => now()->format('Y-m')])->save();
        }

        // Вакансии, приостановленные ранее (блокировка или прежняя повторная проверка), возобновляются
        $resumed = DB::transaction(fn () => $this->resumeSuspended($company));

        $this->audit($admin, 'company.approve', 'company', $company->id, $resumed ? ['resumed' => $resumed] : []);
        $this->notes->companyApproved($company, $firstTime, $resumed);
    }

    /** Компания (заполняет профиль или отклонена) отправляет данные на проверку. */
    public function submitCompany(Company $company): void
    {
        $again = $company->verification_status === 'rejected';
        $company->update(['verification_status' => 'pending', 'verification_note' => null]);

        $this->notes->companySubmitted($company);
        app(AdminNotificationService::class)->companySubmitted($company, $again);
    }

    /** @return \Illuminate\Support\Collection<int, Vacancy> */
    private function suspendLive(Company $company)
    {
        $live = Vacancy::where('company_id', $company->id)
            ->where('status', 'approved')
            ->where('expires_at', '>', now())
            ->get();

        foreach ($live as $vacancy) {
            $vacancy->update(['status' => 'suspended', 'paused_at' => now()]);
        }

        return $live;
    }

    /** Возобновляет приостановленные вакансии с оставшимся сроком и приоритетом. */
    private function resumeSuspended(Company $company): int
    {
        $count = 0;

        foreach (Vacancy::where('company_id', $company->id)->where('status', 'suspended')->get() as $vacancy) {
            $pausedFor = $vacancy->paused_at ? max(0, now()->timestamp - $vacancy->paused_at->timestamp) : 0;

            if ($vacancy->expires_at) {
                $vacancy->expires_at = $vacancy->expires_at->copy()->addSeconds($pausedFor);
            }

            // Оплаченный приоритет, который шёл на момент паузы, тоже сдвигаем
            if ($vacancy->priority_until && $vacancy->paused_at && $vacancy->priority_until->gt($vacancy->paused_at)) {
                $vacancy->priority_until = $vacancy->priority_until->copy()->addSeconds($pausedFor);
            }

            $vacancy->status = 'approved';
            $vacancy->paused_at = null;
            $vacancy->save();
            $count++;
        }

        return $count;
    }

    public function rejectCompany(Company $company, User $admin, string $note): void
    {
        $company->update([
            'verification_status' => 'rejected',
            'verification_note' => $note,
            'verified_at' => null,
            'verified_by' => $admin->id,
        ]);

        $this->audit($admin, 'company.reject', 'company', $company->id, ['note' => $note]);
        $this->notes->companyRejected($company, $note);
    }

    public function approveVacancy(Vacancy $vacancy, User $admin): void
    {
        $company = $vacancy->company;

        if (! $company || ! $company->isApproved()) {
            throw new DomainException('Компания не подтверждена или заблокирована.');
        }

        if ($vacancy->needsCredit()) {
            // Публикация обычно уже зарезервирована при отправке; для старых заявок списываем сейчас
            if (! $vacancy->reserved_credit_id) {
                $credit = $this->credits->consume($company);
                if (! $credit) {
                    throw new DomainException('У компании нет доступных публикаций — отклоните вакансию с пояснением.');
                }
                $vacancy->reserved_credit_id = $credit->id;
            }
            $vacancy->paid_credit_id = $vacancy->reserved_credit_id; // по этой публикации идёт размещение: для учёта дохода
            $vacancy->published_at = now();
            // Срок — тот, на который куплена публикация (если срок в админке поменяли позже, у старых публикаций он прежний)
            $vacancy->expires_at = now()->addDays(\App\Services\CreditService::termDaysOf($vacancy->paid_credit_id));
            $vacancy->paused_at = null;
        } elseif ($vacancy->paused_at) {
            // Отсчёт был остановлен на время модерации — продолжаем с того же места
            $pausedFor = now()->timestamp - $vacancy->paused_at->timestamp;
            $vacancy->expires_at = $vacancy->expires_at->copy()->addSeconds(max(0, $pausedFor));
            $vacancy->paused_at = null;
        }

        $vacancy->reserved_credit_id = null; // публикация потрачена окончательно
        $vacancy->review_prev = null;
        $vacancy->withdrawn_at = $vacancy->withdrawn_hash = $vacancy->withdrawn_published_at = $vacancy->withdrawn_expires_at = null;
        $vacancy->status = 'approved';
        $vacancy->moderation_note = null;
        $vacancy->moderated_at = now();
        $vacancy->moderated_by = $admin->id;
        $vacancy->save();

        $this->audit($admin, 'vacancy.approve', 'vacancy', $vacancy->id);
        $this->notes->vacancyApproved($vacancy);
    }

    public function rejectVacancy(Vacancy $vacancy, User $admin, string $note): void
    {
        $this->credits->releaseFor($vacancy); // зарезервированная публикация возвращается компании

        $vacancy->update([
            'status' => 'rejected',
            'moderation_note' => $note,
            'moderated_at' => now(),
            'moderated_by' => $admin->id,
        ]);

        $this->audit($admin, 'vacancy.reject', 'vacancy', $vacancy->id, ['note' => $note]);
        $this->notes->vacancyRejected($vacancy, $note);
    }

    /** Админ поправил вакансию и вернул её компании в черновики (без публикации). */
    public function returnVacancyToDraft(Vacancy $vacancy, User $admin): void
    {
        $this->credits->releaseFor($vacancy);

        $vacancy->returnToDraft();
        $vacancy->moderated_at = now();
        $vacancy->moderated_by = $admin->id;
        $vacancy->save();

        $this->audit($admin, 'vacancy.edit', 'vacancy', $vacancy->id);
        $this->notes->vacancyEditedByAdmin($vacancy);
    }

    /**
     * Блокировка подтверждённой компании. Опубликованные вакансии ставятся на паузу:
     * срок их публикации останавливается. Возвращает число приостановленных вакансий.
     */
    public function blockCompany(Company $company, User $admin, string $note): int
    {
        $suspended = DB::transaction(function () use ($company, $admin, $note) {
            $company->update([
                'verification_status' => 'blocked',
                'verification_note' => $note,
                'verified_by' => $admin->id,
            ]);

            return $this->suspendLive($company);
        });

        $this->audit($admin, 'company.block', 'company', $company->id, ['note' => $note, 'suspended' => $suspended->count()]);
        $this->notes->companyBlocked($company, $note);

        if ($suspended->isNotEmpty()) {
            $this->notes->vacanciesSuspended($company, $suspended);
        }

        return $suspended->count();
    }

    /** Снятие блокировки: приостановленные вакансии возобновляются с оставшимся сроком. */
    public function unblockCompany(Company $company, User $admin): int
    {
        $resumed = DB::transaction(function () use ($company, $admin) {
            $company->update([
                'verification_status' => 'approved',
                'verification_note' => null,
                'verified_at' => now(),
                'verified_by' => $admin->id,
            ]);

            return $this->resumeSuspended($company);
        });

        $this->audit($admin, 'company.unblock', 'company', $company->id, ['resumed' => $resumed]);
        $this->notes->companyUnblocked($company, $resumed);

        return $resumed;
    }

    /**
     * Админ заново публикует ту же вакансию (например, после спора): срок снова тот, на который была куплена публикация (или текущий из настроек), с этого момента,
     * вакансия поднимается в начало списка. Публикация с баланса компании не списывается.
     */
    public function republishVacancy(Vacancy $vacancy, User $admin): void
    {
        $company = $vacancy->company;

        if (! $company || ! $company->isApproved()) {
            throw new DomainException('Компания не подтверждена или заблокирована.');
        }

        if (in_array($vacancy->status, ['draft', 'pending', 'suspended'], true)) {
            throw new DomainException('Эту вакансию нельзя переопубликовать в текущем статусе: для вакансии на модерации используйте «Одобрить».');
        }

        $vacancy->published_at = now();
        $vacancy->expires_at = now()->addDays(\App\Services\CreditService::termDaysOf($vacancy->paid_credit_id));
        $vacancy->paused_at = null;
        $vacancy->reserved_credit_id = null;
        $vacancy->status = 'approved';
        $vacancy->moderation_note = null;
        $vacancy->moderated_at = now();
        $vacancy->moderated_by = $admin->id;
        $vacancy->save();

        $this->audit($admin, 'vacancy.republish', 'vacancy', $vacancy->id);
        $this->notes->vacancyRepublished($vacancy);
    }

    public function audit(User $admin, string $action, string $type, string $id, array $details = []): void
    {
        AdminAuditLog::create([
            'admin_id' => $admin->id,
            'action' => $action,
            'subject_type' => $type,
            'subject_id' => $id,
            'details' => $details ?: null,
        ]);
    }
}
