<?php

namespace App\Console\Commands;

use App\Models\Vacancy;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class ExpireVacancies extends Command
{
    protected $signature = 'vacancies:expire';
    protected $description = 'Переводит вакансии с истёкшим сроком размещения в статус expired и уведомляет компании';

    public function handle(NotificationService $notes): int
    {
        $n = 0;

        Vacancy::with('company')
            ->where('status', 'approved')
            ->where('expires_at', '<=', now())
            ->chunkById(100, function ($vacancies) use ($notes, &$n) {
                foreach ($vacancies as $vacancy) {
                    $vacancy->update(['status' => 'expired']);
                    $notes->vacancyExpired($vacancy);
                    $n++;
                }
            });

        $this->info("Снято с публикации: {$n}");

        return self::SUCCESS;
    }
}
