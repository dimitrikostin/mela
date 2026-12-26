<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyProfileChange;
use App\Services\FinanceService;
use App\Models\SupportThread;
use App\Models\Vacancy;

class AdminController extends Controller
{
    public function dashboard(FinanceService $finance)
    {
        return view('admin.dashboard', [
            'pendingCompanies' => Company::where('verification_status', 'pending')->count(),
            'totalCompanies' => Company::count(),
            'pendingVacancies' => Vacancy::where('status', 'pending')->count(),
            'publishedVacancies' => Vacancy::published()->count(),
            'trashed' => Vacancy::onlyTrashed()->count(),
            'profileChanges' => CompanyProfileChange::whereNull('reviewed_at')->count(),
            'supportUnread' => SupportThread::where('admin_unread_count', '>', 0)->count(),
            'revenue' => $all = $finance->totals(),
            'revenueMonth' => $finance->totals(now()->startOfMonth()),
            // Заказчики и исполнители
            // Заказчики — без тех, кто завёл профиль исполнителя (их считает строка «исполнителей»)
            'customers' => \App\Models\User::where('role', \App\Models\User::ROLE_CUSTOMER)->whereDoesntHave('executorProfile')->count(),
            'customersMonth' => \App\Models\User::where('role', \App\Models\User::ROLE_CUSTOMER)->whereDoesntHave('executorProfile')->where('created_at', '>=', now()->startOfMonth())->count(),
            'executors' => \App\Models\ExecutorProfile::where('status', 'approved')->count(),
            'executorsPending' => \App\Models\ExecutorProfile::where('status', 'pending')->count(),
            'executorsMonth' => \App\Models\ExecutorProfile::where('created_at', '>=', now()->startOfMonth())->count(),
            'servicesPublished' => \App\Models\ExecutorService::published()->count(),
            'servicesPending' => \App\Models\ExecutorService::where('moderation_status', 'pending')->count(),
            'requestsOpen' => \App\Models\ServiceRequest::onBoard()->count(),
            'ordersActive' => \App\Models\ServiceOrder::whereIn('status', ['proposed', 'in_progress', 'review'])->count(),
            'complaintsOpen' => \Illuminate\Support\Facades\Schema::hasTable('complaints') ? \App\Models\Complaint::where('status', 'new')->count() : 0,
        ]);
    }
}
