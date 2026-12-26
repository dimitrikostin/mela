<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\CreditService;
use Illuminate\Console\Command;

class GrantMonthlyFree extends Command
{
    protected $signature = 'credits:monthly-free';
    protected $description = 'С 1-го числа месяца даёт каждой одобренной компании (независимо от тарифа) одну бесплатную публикацию, если бесплатных не осталось';

    public function handle(CreditService $credits): int
    {
        if ((int) config('slonj.monthly_free', 0) < 1) {
            $this->info('Ежемесячные бесплатные публикации отключены (slonj.monthly_free = 0).');

            return self::SUCCESS;
        }

        $month = now()->format('Y-m');
        $granted = 0;
        $checked = 0;

        // Проверяем каждую компанию один раз за месяц (маркер free_refill_month).
        // Запускается ежечасно, поэтому пропущенный из-за простоя сервера запуск ничего не теряет.
        Company::where('verification_status', 'approved')
            ->where(fn ($q) => $q->whereNull('free_refill_month')->orWhere('free_refill_month', '!=', $month))
            ->chunkById(200, function ($companies) use ($credits, &$granted, &$checked) {
                foreach ($companies as $company) {
                    $checked++;

                    if ($credits->refillMonthlyFree($company)) {
                        $granted++;
                    }
                }
            });

        $this->info("Проверено компаний: {$checked}, начислено бесплатных: {$granted}");

        return self::SUCCESS;
    }
}
