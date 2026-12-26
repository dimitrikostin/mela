<?php

namespace App\Support;

use App\Models\AdminNotification;
use App\Models\Company;
use App\Models\CompanyProfileChange;
use App\Models\Complaint;
use App\Models\ExecutorProfile;
use App\Models\ExecutorReview;
use App\Models\ExecutorService;
use App\Models\ServiceOrder;
use App\Models\SupportThread;
use App\Models\User;
use App\Services\Notifier;

/** Счётчики для значков в меню разделов. Ключ — data-key пункта меню. Один источник для страниц и для обновления без перезагрузки. */
class NavBadges
{
    /** $scope: admin | me (заказчик/исполнитель) | cabinet (компания). Один пользователь может иметь несколько кабинетов, поэтому счётчики считаются для того, который открыт. */
    /**
     * Для опроса из браузера: счётчики админа одинаковы у всех администраторов, поэтому считаем их один раз
     * на 10 секунд на всех (серверный кэш). $fresh — сразу после действия пользователя, в обход кэша.
     */
    public static function polled(?User $user, ?string $scope, bool $fresh = false): array
    {
        if (! $user) {
            return [];
        }

        $isAdminScope = $scope === 'admin' || ($scope === null && $user->isAdmin());

        if ($isAdminScope && $user->isAdmin() && ! $fresh) {
            return \Illuminate\Support\Facades\Cache::remember('navbadges:admin', 10, fn () => self::for($user, 'admin'));
        }

        $r = self::for($user, $scope);

        if ($isAdminScope && $user->isAdmin()) {
            \Illuminate\Support\Facades\Cache::put('navbadges:admin', $r, 10); // свежий результат сразу становится общим
        }

        return $r;
    }

    public static function for(?User $user, ?string $scope = null): array
    {
        if (! $user) {
            return [];
        }

        $scope = $scope ?: ($user->isAdmin() ? 'admin' : (($user->role === User::ROLE_COMPANY && $user->isCompany()) || ! ($user->isCustomer() || $user->isExecutor()) ? 'cabinet' : 'me'));

        if ($scope === 'admin' && $user->isAdmin()) {
            return [
                'notifications' => AdminNotification::whereNull('read_at')->count(),
                'companies' => Company::where('verification_status', 'pending')->count()
                    + \App\Models\CompanyProfileChange::whereNull('reviewed_at')->distinct()->count('company_id'),
                'profile-changes' => CompanyProfileChange::whereNull('reviewed_at')->count(),
                'executors' => ExecutorProfile::where('status', 'pending')
                    ->orWhere(fn ($q) => $q->where('status', 'approved')->where('needs_review', true))->count(),
                'vacancies' => \App\Models\Vacancy::where('status', 'pending')->count(),
                'services' => ExecutorService::where('moderation_status', 'pending')->where('is_blocked', false)->count(),
                'requests' => \App\Models\ServiceRequest::where('status', 'pending')->count(),
                'works' => \App\Models\ExecutorWork::needsReview()->count(),
                'reviews' => ExecutorReview::whereNotNull('disputed_at')->count(),
                'complaints' => Complaint::where('status', 'new')->count(),
                'errors' => \App\Models\ErrorReport::where('status', 'new')->count(),
                'support' => SupportThread::where('admin_unread_count', '>', 0)->count(),
            ];
        }

        if ($scope === 'me') {
            return [
                'chats' => $user->unreadChats(),
                'notifications' => Notifier::unread($user),
                // Заказы, которые ждут моего ответа: как исполнителя (новые) и как заказчика (на подтверждение)
                'orders' => ServiceOrder::where('executor_user_id', $user->id)->where('status', 'proposed')->count()
                    + ServiceOrder::where('customer_id', $user->id)->where('status', 'review')->count(),
                'support' => (int) SupportThread::where('user_id', $user->id)->value('company_unread_count'),
            ];
        }

        $company = $user->company;

        return [
            'chats' => $user->unreadChats(),
            'orders' => ServiceOrder::where('executor_user_id', $user->id)->where('status', 'proposed')->count()
                + ServiceOrder::where('customer_id', $user->id)->where('status', 'review')->count(),
            'notifications' => $company ? $company->notifications()->whereNull('read_at')->count() : 0,
            'support' => $company ? (int) ($company->supportThread?->company_unread_count ?? 0) : 0,
        ];
    }
}
