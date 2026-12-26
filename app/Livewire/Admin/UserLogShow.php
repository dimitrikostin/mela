<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\User;
use App\Services\UserTimeline;
use App\Support\Journals;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Логи пользователя')]
class UserLogShow extends Component
{
    use Flashes, RequiresAdmin;

    public string $userId = '';

    /** Включённые фильтры: all или список ключей через запятую (в адресе, чтобы ссылки из уведомлений открывали нужный фильтр). */
    #[Url(as: 'f')]
    public string $f = 'all';

    /** Период: all, week, month, quarter, year, custom. */
    #[Url(as: 'p')]
    public string $period = 'all';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public int $limit = 200;

    public array $sel = [];

    public function mount(User $user): void
    {
        abort_if($user->isAdmin(), 404);
        $this->userId = $user->id;
        $this->sel = $this->parse($this->f);
    }

    private function parse(string $f): array
    {
        $all = array_keys(UserTimeline::CATS);

        if ($f === 'none') {
            return []; // все фильтры выключены сознательно: список пустой
        }

        return $f === 'all' || $f === '' ? $all : array_values(array_intersect($all, explode(',', $f)));
    }

    private function syncUrl(): void
    {
        $this->sel = array_values(array_intersect(array_keys(UserTimeline::CATS), $this->sel));
        $this->f = count($this->sel) === count(UserTimeline::CATS) ? 'all' : ($this->sel ? implode(',', $this->sel) : 'none');
        $this->limit = 200;
    }

    public function updatedSel(): void
    {
        $this->syncUrl();
    }

    /** Включить или выключить все фильтры сразу. */
    public function toggleAll(): void
    {
        $this->sel = count($this->sel) === count(UserTimeline::CATS) ? [] : array_keys(UserTimeline::CATS);
        $this->syncUrl();
    }

    /** Только один вид событий. */
    public function onlyCat(string $cat): void
    {
        $this->sel = [$cat];
        $this->syncUrl();
    }

    public function setPeriod(string $p): void
    {
        $this->period = $p;
        $this->limit = 200;
    }

    // ---- Действия с профилем исполнителя прямо с карточки пользователя ----

    private function executorProfile(): \App\Models\ExecutorProfile
    {
        return \App\Models\ExecutorProfile::with('user')->where('user_id', $this->userId)->firstOrFail();
    }

    public function approveProfile(\App\Services\ExecutorModerationService $mod): void
    {
        $p = $this->executorProfile();
        if ($p->status === 'approved') {
            $this->fail('Профиль уже одобрен.');
            return;
        }
        if ($why = $p->incompleteReason()) {
            $this->fail('Профиль не заполнен: '.$why);
            return;
        }
        try {
            $mod->approve($p, auth()->user());
            $this->ok('Профиль одобрен, исполнитель получил уведомление и может публиковать услуги.');
        } catch (\DomainException $e) {
            $this->fail($e->getMessage());
        }
    }

    /** Профиль-черновик заполнен, но исполнитель не нажал «Отправить на проверку» — отправляем за него. */
    public function sendProfileToReview(): void
    {
        $p = $this->executorProfile();
        if (! in_array($p->status, ['draft', 'rejected'], true)) {
            $this->fail('Отправить на проверку можно только черновик или отклонённый профиль.');
            return;
        }
        if ($why = $p->incompleteReason()) {
            $this->fail('Профиль не заполнен: '.$why);
            return;
        }
        $p->forceFill(['status' => 'pending', 'rejection_reason' => null])->save();
        \App\Models\AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'executor.to_review', 'subject_type' => 'executor_profile', 'subject_id' => $p->id, 'details' => []]);
        $this->ok('Профиль отправлен на проверку. Его можно одобрить здесь же.');
    }

    /** Вернуть бесплатные первые дни: только если ничего не оплачивалось (иначе бонус уже учтён в оплате). */
    public function resetTrial(): void
    {
        $p = $this->executorProfile();
        if (! $p->trial_used_at) {
            $this->fail('Бесплатный период не использован — возвращать нечего.');
            return;
        }
        if (\App\Models\ExecutorPayment::where('executor_profile_id', $p->id)->whereIn('status', ['paid', 'partially_refunded', 'refunded'])->exists()) {
            $this->fail('У исполнителя есть оплаты: бесплатный период положен только до первой оплаты.');
            return;
        }
        $p->forceFill(['trial_used_at' => null])->save();
        \App\Models\AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'executor.trial_reset', 'subject_type' => 'executor_profile', 'subject_id' => $p->id, 'details' => []]);
        $this->ok('Бесплатные первые дни снова доступны исполнителю.');
    }

    public function more(): void
    {
        $this->limit += 200;
    }

    public function render(UserTimeline $timeline)
    {
        $user = User::with(['company', 'executorProfile'])->findOrFail($this->userId);
        $this->sel = $this->parse($this->f);

        $error = null;
        $from = $to = null;

        if ($this->period !== 'all') {
            try {
                [$from, $to] = Journals::range($this->period, $this->from, $this->to);
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        $events = $error ? collect() : $timeline->for($user, $from, $to, $this->sel, $this->limit + 1);
        $hasMore = $events->count() > $this->limit;

        $profile = $user->executorProfile;
        $trialLog = $profile?->trial_used_at
            ? \App\Models\AccessLog::where('user_id', $user->id)->where('event', 'executor.trial')->latest('id')->first()
            : null;

        return view('livewire.admin.user-log-show', [
            'profile' => $profile,
            'profileIncomplete' => $profile?->incompleteReason(),
            'trialAvailable' => $profile ? app(\App\Services\ExecutorBillingService::class)->trialAvailable($profile) : false,
            'trialLog' => $trialLog,
            'trialService' => $trialLog?->subject_id ? \App\Models\ExecutorService::find($trialLog->subject_id) : null,
            'services' => $profile ? $profile->services()->with('profile')->get() : collect(),
            'execPayments' => $profile ? \App\Models\ExecutorPayment::with('service')->where('executor_profile_id', $profile->id)->latest('id')->limit(30)->get() : collect(),
            'requests' => \App\Models\ServiceRequest::where('customer_id', $user->id)->latest('id')->limit(30)->get(),
            'vacancies' => $user->company ? $user->company->vacancies()->latest('id')->limit(30)->get() : collect(),
            'companyPayments' => $user->company ? \App\Models\Payment::where('company_id', $user->company->id)->latest('id')->limit(30)->get() : collect(),
            'pendingRefunds' => $user->company ? \App\Models\RefundRequest::where('company_id', $user->company->id)->where('status', 'pending')->count() : 0,
            'u' => $user, 'events' => $events->take($this->limit), 'hasMore' => $hasMore, 'cats' => UserTimeline::CATS, 'error' => $error,
            'periods' => ['all' => 'Всё время'] + Journals::PERIODS,
        ]);
    }
}
