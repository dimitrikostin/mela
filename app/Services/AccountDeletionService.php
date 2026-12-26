<?php

namespace App\Services;

use App\Models\AccessLog;
use App\Models\Company;
use App\Models\ExecutorProfile;
use App\Models\ServiceOrder;
use App\Models\ServiceRequest;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Vacancy;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Удаление аккаунта самим пользователем: аккаунт, компания, вакансии, профиль исполнителя отключаются
 * (soft delete) и пропадают из сайта и кабинета, данные остаются в базе до решения администратора
 * («Удалённые пользователи»). Полное уничтожение — AccountDestroyService.
 */
class AccountDeletionService
{
    /** Что мешает удалить аккаунт прямо сейчас. @return array<int,string> */
    public function blockers(User $user): array
    {
        $out = [];

        if ($user->isAdmin()) {
            $out[] = 'Аккаунт администратора удаляется только суперадминистратором в разделе «Администраторы».';
        }

        $active = ServiceOrder::where(fn ($w) => $w->where('customer_id', $user->id)->orWhere('executor_user_id', $user->id))
            ->whereIn('status', ['proposed', 'in_progress', 'review'])->count();

        if ($active) {
            $out[] = "Есть незавершённые заказы: {$active}. Завершите или отмените их в разделе «Заказы».";
        }

        return $out;
    }

    public function disable(User $user): void
    {
        if ($reasons = $this->blockers($user)) {
            throw new DomainException($reasons[0]);
        }

        $company = Company::where('user_id', $user->id)->first();
        $profile = ExecutorProfile::where('user_id', $user->id)->first();
        $name = $company?->name ?: $user->name;

        DB::transaction(function () use ($user, $company, $profile) {
            if ($company) {
                // Автопродление отключаем: после удаления списаний быть не должно. Оставшийся оплаченный срок не возвращается.
                Subscription::where('company_id', $company->id)->where('status', 'active')->each(
                    fn (Subscription $s) => $s->update(['status' => 'canceled', 'auto_renew' => false, 'canceled_at' => now()])
                );
                Vacancy::where('company_id', $company->id)->get()->each->delete();
                $company->delete();
            }

            if ($profile) {
                $profile->forceFill(['status' => 'blocked', 'moderation_notice' => 'Аккаунт удалён владельцем.'])->save();
                $profile->delete();
            }

            ServiceRequest::where('customer_id', $user->id)->whereIn('status', ['open', 'pending'])->update(['status' => 'cancelled']);

            DB::table('login_codes')->where('user_id', $user->id)->delete();
            DB::table('trusted_devices')->where('user_id', $user->id)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $user->forceFill(['self_deleted_at' => now(), 'remember_token' => null])->save();
            $user->delete();
        });

        AccessLog::record('account.self_delete', $user->id, 'user', $user->id, ['company' => (bool) $company, 'executor' => (bool) $profile]);

        app(AdminNotificationService::class)->notify('info', 'Пользователь удалил аккаунт',
            "«{$name}» ({$user->email}) удалил аккаунт. Данные отключены; выгрузить или уничтожить их можно в разделе «Удалённые пользователи».".($user->data_exported_at ? ' Данные пользователь скачал.' : ' Данные пользователь не скачивал.'),
            route('admin.deleted-users', [], false));
    }
}
