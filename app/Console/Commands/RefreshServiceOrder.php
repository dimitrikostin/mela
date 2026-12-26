<?php

namespace App\Console\Commands;

use App\Models\ExecutorService;
use Illuminate\Console\Command;

class RefreshServiceOrder extends Command
{
    protected $signature = 'services:refresh-order';
    protected $description = 'Бесплатно поднимает в каталоге опубликованные услуги, которые не поднимались больше месяца, чтобы список ротировался и никто не оседал внизу';

    public function handle(): int
    {
        $days = (int) config('slonj.executor.relist_days', 30);

        // Услуги поднимаются в том порядке, в котором дошёл срок, поэтому у каждой своя дата и они не склеиваются в один блок
        $n = 0;
        ExecutorService::published()->where('listed_at', '<=', now()->subDays($days))->orderBy('listed_at')->chunkById(200, function ($rows) use (&$n) {
            foreach ($rows as $s) {
                $s->forceFill(['listed_at' => now()])->saveQuietly();
                $n++;
            }
        });

        $this->info("Поднято услуг: {$n}");

        return self::SUCCESS;
    }
}
