<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\BillingService;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class RenewSubscriptions extends Command
{
    protected $signature = 'subscriptions:renew';
    protected $description = 'Продлевает подписки с автопродлением, завершает остальные';

    public function handle(BillingService $billing, NotificationService $notes): int
    {
        // Месяц подписки без единой вакансии: публикации переносятся на следующий период (до продления, пока они не истекли)
        $carried = $billing->carryUnusedMonths();

        $due = Subscription::with(['plan', 'company'])
            ->where('status', 'active')->where('auto_renew', true)
            ->where('current_period_end', '<=', now())->get();

        foreach ($due as $sub) {
            $billing->renew($sub);
        }

        // Годовые подписки: очередная месячная порция публикаций
        $granted = 0;
        $monthly = Subscription::with(['plan', 'company'])
            ->whereIn('status', ['active', 'canceled'])
            ->whereNotNull('next_credit_at')->where('next_credit_at', '<=', now())->get();

        foreach ($monthly as $sub) {
            $granted += $billing->grantDueCredits($sub);
        }

        // Всё, что осталось просроченным (отменённые или не продлённые), завершаем
        $ended = Subscription::with(['plan', 'company'])
            ->whereIn('status', ['active', 'canceled'])
            ->where('current_period_end', '<=', now())->get();

        foreach ($ended as $sub) {
            $sub->update(['status' => 'expired']);
            $notes->subscriptionEnded($sub);
        }

        $this->info('Перенесено месяцев: '.$carried.', продлено: '.$due->count().', месячных порций: '.$granted.', завершено: '.$ended->count());

        return self::SUCCESS;
    }
}
