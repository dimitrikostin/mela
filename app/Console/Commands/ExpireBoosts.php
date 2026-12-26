<?php

namespace App\Console\Commands;

use App\Models\Vacancy;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class ExpireBoosts extends Command
{
    protected $signature = 'boosts:expire';
    protected $description = 'Уведомляет компании об окончании приоритетного размещения вакансий';

    public function handle(NotificationService $notes): int
    {
        $n = 0;

        // Только опубликованные: у приостановленных срок приоритета «заморожен»
        Vacancy::with('company')
            ->where('status', 'approved')
            ->whereNotNull('priority_until')
            ->where('priority_until', '<=', now())
            ->chunkById(100, function ($vacancies) use ($notes, &$n) {
                foreach ($vacancies as $vacancy) {
                    $notes->boostEnded($vacancy);
                    Vacancy::whereKey($vacancy->id)->update(['priority_until' => null]); // повторно не уведомляем
                    $n++;
                }
            });

        $this->info("Приоритет закончился у вакансий: {$n}");

        return self::SUCCESS;
    }
}
