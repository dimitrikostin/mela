<?php

namespace App\Console\Commands;

use App\Models\Vacancy;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class RemindExpiringVacancies extends Command
{
    protected $signature = 'vacancies:remind';
    protected $description = 'Уведомляет компании, что до окончания вакансии осталось 7, 3 или 1 день';

    public function handle(NotificationService $notes): int
    {
        $sent = 0;

        Vacancy::with('company')
            ->where('status', 'approved')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDays(7))
            ->chunkById(100, function ($vacancies) use ($notes, &$sent) {
                foreach ($vacancies as $vacancy) {
                    $left = now()->diffInDays($vacancy->expires_at, false); // дробное число дней
                    $threshold = $left <= 1 ? 1 : ($left <= 3 ? 3 : 7);

                    // Каждый порог — один раз; если задержка пропустила порог, шлём ближайший актуальный
                    if ($vacancy->expiry_notice_days !== null && $vacancy->expiry_notice_days <= $threshold) {
                        continue;
                    }

                    $notes->vacancyExpiring($vacancy, max(1, (int) ceil($left)));
                    Vacancy::whereKey($vacancy->id)->update(['expiry_notice_days' => $threshold]);
                    $sent++;
                }
            });

        $this->info("Отправлено напоминаний: {$sent}");

        return self::SUCCESS;
    }
}
