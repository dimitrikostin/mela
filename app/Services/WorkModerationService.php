<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\ExecutorWork;
use App\Models\ExecutorWorkPhoto;
use App\Models\User;
use DomainException;

/** Проверка работ в галерее: отдельно новое или изменённое описание и отдельно каждое новое фото. */
class WorkModerationService
{
    /** Одобряет описание (новое или правку) и все фото на проверке. */
    public function approveAll(ExecutorWork $work, User $admin): void
    {
        $data = ['moderation_status' => 'approved', 'moderation_note' => null, 'has_pending_text' => false, 'pending_title' => null, 'pending_description' => null];

        if ($work->has_pending_text) {
            $data['title'] = $work->pending_title;
            $data['description'] = $work->pending_description;
        }

        $work->forceFill($data)->save();
        $work->photos()->where('moderation_status', 'pending')->update(['moderation_status' => 'approved', 'moderation_note' => null]);
        $this->raise($work);
        $this->tell($work->profile?->user, 'success', 'Работа одобрена', '«'.$work->title.'» опубликована в вашей галерее.');
        $this->audit($admin, 'work.approve', $work->id);
    }

    public function approvePhoto(ExecutorWorkPhoto $photo, User $admin): void
    {
        $photo->forceFill(['moderation_status' => 'approved', 'moderation_note' => null])->save();
        $photo->work && $this->raise($photo->work);
        $this->tell($photo->work?->profile?->user, 'success', 'Фото одобрено', 'Фото к работе «'.$photo->work?->title.'» опубликовано.');
        $this->audit($admin, 'work_photo.approve', $photo->id, [], 'work_photo');
    }

    public function rejectPhoto(ExecutorWorkPhoto $photo, User $admin, string $reason): void
    {
        $this->needReason($reason);
        $photo->forceFill(['moderation_status' => 'rejected', 'moderation_note' => $reason])->save();
        $this->tell($photo->work?->profile?->user, 'danger', 'Фото не одобрено', 'Работа «'.$photo->work?->title.'». Причина: '.$reason);
        $this->audit($admin, 'work_photo.reject', $photo->id, ['reason' => $reason], 'work_photo');
    }

    /** Отклоняет описание: новая работа получает статус «отклонена», правка опубликованной просто отбрасывается. */
    public function rejectText(ExecutorWork $work, User $admin, string $reason): void
    {
        $this->needReason($reason);

        if ($work->moderation_status === 'pending') {
            $work->forceFill(['moderation_status' => 'rejected', 'moderation_note' => $reason])->save();
        } else {
            $work->forceFill(['has_pending_text' => false, 'pending_title' => null, 'pending_description' => null, 'moderation_note' => $reason])->save();
        }

        $this->tell($work->profile?->user, 'danger', 'Описание работы не одобрено', '«'.$work->title.'». Причина: '.$reason);
        $this->audit($admin, 'work.reject_text', $work->id, ['reason' => $reason]);
    }

    public function hide(ExecutorWork $work, User $admin, string $reason): void
    {
        $this->needReason($reason);
        $work->update(['is_hidden' => true, 'hidden_reason' => $reason]);
        $this->tell($work->profile?->user, 'danger', 'Работа скрыта', '«'.$work->title.'». Причина: '.$reason);
        $this->audit($admin, 'work.hide', $work->id, ['reason' => $reason]);
    }

    public function unhide(ExecutorWork $work, User $admin): void
    {
        $work->update(['is_hidden' => false, 'hidden_reason' => null]);
        $this->audit($admin, 'work.unhide', $work->id);
    }

    /** Одобренная работа поднимает услугу (привязанную к работе или все опубликованные услуги профиля) не чаще раза в 7 дней. */
    private function raise(ExecutorWork $work): void
    {
        try {
            $work->profile?->raiseServices(7, $work->executor_service_id ?? null);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function tell(?User $user, string $kind, string $title, string $body): void
    {
        if (! $user) {
            return;
        }

        try {
            app(Notifier::class)->notify($user, $kind, $title, $body, \App\Support\LegacyRoute::url('me.works'), 'Открыть');
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function needReason(string $reason): void
    {
        if (trim($reason) === '') {
            throw new DomainException('Укажите причину: исполнитель её увидит.');
        }
    }

    private function audit(User $admin, string $action, string $id, array $details = [], string $type = 'executor_work'): void
    {
        AdminAuditLog::create(['admin_id' => $admin->id, 'action' => $action, 'subject_type' => $type, 'subject_id' => $id, 'details' => $details ?: null]);
    }
}
