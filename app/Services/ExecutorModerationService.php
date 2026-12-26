<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\ExecutorProfile;
use App\Models\ExecutorService;
use App\Models\User;
use DomainException;
use Illuminate\Support\Str;

class ExecutorModerationService
{
    public function approve(ExecutorProfile $profile, User $admin): void
    {
        if (! $profile->user?->hasVerifiedEmail()) {
            throw new DomainException('Исполнитель ещё не подтвердил email.');
        }

        if ($profile->status === 'blocked') {
            throw new DomainException('Профиль заблокирован. Сначала снимите блокировку.');
        }

        $profile->forceFill([
            'status' => 'approved',
            'rejection_reason' => null,
            'needs_review' => false,
            'moderated_at' => now(),
            'moderated_by' => $admin->id,
            'slug' => $profile->slug ?: Str::slug($profile->display_name).'-'.substr($profile->id, -8),
        ])->save();

        $this->tell($profile->user, 'success', 'Профиль одобрен', 'Администратор одобрил профиль услуг. Теперь можно публиковать услуги.', 'me.profile');
        $this->audit($admin, 'executor.approve', $profile);
    }

    public function reject(ExecutorProfile $profile, User $admin, string $reason): void
    {
        if (trim($reason) === '') {
            throw new DomainException('Укажите причину отказа: исполнитель её увидит.');
        }

        $profile->forceFill([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'needs_review' => false,
            'moderated_at' => now(),
            'moderated_by' => $admin->id,
        ])->save();

        $this->tell($profile->user, 'danger', 'Профиль не одобрен', 'Причина: '.$reason, 'me.profile');
        $this->audit($admin, 'executor.reject', $profile, ['reason' => $reason]);
    }

    /** Блокировка скрывает профиль из каталога сразу; оплаченный срок сохраняется и продолжит идти. */
    public function block(ExecutorProfile $profile, User $admin, string $reason): void
    {
        if (trim($reason) === '') {
            throw new DomainException('Укажите причину блокировки: исполнитель её увидит.');
        }

        $profile->forceFill([
            'status' => 'blocked',
            'rejection_reason' => $reason,
            'needs_review' => false,
            'moderated_at' => now(),
            'moderated_by' => $admin->id,
        ])->save();

        $this->tell($profile->user, 'danger', 'Профиль заблокирован', 'Причина: '.$reason, 'me.profile');
        $this->audit($admin, 'executor.block', $profile, ['reason' => $reason]);
    }

    public function unblock(ExecutorProfile $profile, User $admin): void
    {
        if ($profile->status !== 'blocked') {
            return;
        }

        $profile->forceFill([
            'status' => 'approved',
            'rejection_reason' => null,
            'moderated_at' => now(),
            'moderated_by' => $admin->id,
            'slug' => $profile->slug ?: Str::slug($profile->display_name).'-'.substr($profile->id, -8),
        ])->save();

        $this->tell($profile->user, 'success', 'Профиль разблокирован', 'Профиль услуг снова доступен.', 'me.profile');
        $this->audit($admin, 'executor.unblock', $profile);
    }

    /** Администратор просмотрел изменения одобренного профиля и оставил как есть. */
    public function markReviewed(ExecutorProfile $profile, User $admin): void
    {
        $profile->forceFill(['needs_review' => false, 'review_changes' => null])->save();
        $this->audit($admin, 'executor.reviewed', $profile);
    }

    /** Принять один изменённый раздел профиля. */
    public function acceptSection(ExecutorProfile $profile, string $section, User $admin): void
    {
        $this->closeSection($profile, $section);
        $this->audit($admin, 'executor.section_accept', $profile, ['section' => $section]);
    }

    /** Вернуть прежнее значение раздела (название, о себе) или убрать новое фото. Причина записывается в журнал. */
    public function revertSection(ExecutorProfile $profile, string $section, User $admin, string $reason): void
    {
        if (trim($reason) === '') {
            throw new DomainException('Укажите причину: исполнитель её увидит.');
        }

        $change = ($profile->review_changes ?? [])[$section] ?? null;

        match ($section) {
            'name' => $change && ($change['prev'] ?? null) ? $profile->display_name = $change['prev'] : null,
            'about' => $profile->about = $change['prev'] ?? null,
            'photo' => $this->dropPhoto($profile),
            default => throw new DomainException('Этот раздел можно только принять.'),
        };

        $profile->moderation_notice = $reason;
        $this->closeSection($profile, $section);
        $this->tell($profile->user, 'warning', 'Правка профиля отклонена', 'Причина: '.$reason, 'me.profile');
        $this->audit($admin, 'executor.section_revert', $profile, ['section' => $section, 'reason' => $reason]);
    }

    private function dropPhoto(ExecutorProfile $profile): void
    {
        app(ExecutorPhotoService::class)->delete($profile->photo_path);
        $profile->photo_path = null;
    }

    private function closeSection(ExecutorProfile $profile, string $section): void
    {
        $changes = $profile->review_changes ?? [];
        unset($changes[$section]);
        $profile->review_changes = $changes ?: null;
        $profile->needs_review = (bool) $changes;
        $profile->save();
    }

    // ---- Услуги (публикации) ----

    public function approveService(ExecutorService $service, User $admin): void
    {
        $service->forceFill(['moderation_status' => 'approved', 'moderation_note' => null, 'review_prev' => null])->save();
        $this->tell($service->profile?->user, 'success', 'Услуга одобрена', '«'.$service->title.'» прошла проверку. Теперь её можно опубликовать.', 'me.services');
        $this->auditService($admin, 'executor_service.approve', $service);
    }

    public function rejectService(ExecutorService $service, User $admin, string $reason): void
    {
        if (trim($reason) === '') {
            throw new DomainException('Укажите причину отказа: исполнитель её увидит.');
        }

        $service->forceFill(['moderation_status' => 'rejected', 'moderation_note' => $reason])->save();
        $this->tell($service->profile?->user, 'danger', 'Услуга не одобрена', '«'.$service->title.'». Причина: '.$reason, 'me.services');
        $this->auditService($admin, 'executor_service.reject', $service, ['reason' => $reason]);
    }

    public function blockService(ExecutorService $service, User $admin, string $reason): void
    {
        if (trim($reason) === '') {
            throw new DomainException('Укажите причину блокировки: исполнитель её увидит.');
        }

        $service->forceFill(['is_blocked' => true, 'block_reason' => $reason])->save();
        $this->tell($service->profile?->user, 'danger', 'Услуга заблокирована', '«'.$service->title.'». Причина: '.$reason, 'me.services');
        $this->auditService($admin, 'executor_service.block', $service, ['reason' => $reason]);
    }

    public function unblockService(ExecutorService $service, User $admin): void
    {
        $service->forceFill(['is_blocked' => false, 'block_reason' => null])->save();
        $this->tell($service->profile?->user, 'success', 'Услуга разблокирована', '«'.$service->title.'» снова доступна.', 'me.services');
        $this->auditService($admin, 'executor_service.unblock', $service);
    }

    /** Уведомление исполнителю (у аккаунта компании оно попадает в ленту кабинета компании). Сбой уведомления не должен ломать модерацию. */
    private function tell(?User $user, string $kind, string $title, string $body, string $route): void
    {
        if (! $user) {
            return;
        }

        try {
            app(Notifier::class)->notify($user, $kind, $title, $body, route($route), 'Открыть');
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function auditService(User $admin, string $action, ExecutorService $service, array $details = []): void
    {
        AdminAuditLog::create([
            'admin_id' => $admin->id,
            'action' => $action,
            'subject_type' => 'executor_service',
            'subject_id' => $service->id,
            'details' => $details ?: null,
        ]);
    }

    private function audit(User $admin, string $action, ExecutorProfile $profile, array $details = []): void
    {
        AdminAuditLog::create([
            'admin_id' => $admin->id,
            'action' => $action,
            'subject_type' => 'executor_profile',
            'subject_id' => $profile->id,
            'details' => $details ?: null,
        ]);
    }
}
