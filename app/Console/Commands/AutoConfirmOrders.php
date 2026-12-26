<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class AutoConfirmOrders extends Command
{
    protected $signature = 'orders:auto-confirm';
    protected $description = 'Закрывает заказы, которые исполнитель отметил выполненными, а заказчик не подтвердил в срок';

    public function handle(OrderService $orders): int
    {
        $this->info('Напоминаний: '.$orders->remindDue());
        $this->info('Закрыто заказов: '.$orders->autoConfirmDue());

        return self::SUCCESS;
    }
}
