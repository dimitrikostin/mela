<?php

namespace App\Console\Commands;

use App\Models\ExecutorPayment;
use App\Models\Payment;
use Illuminate\Console\Command;

class ExpirePendingPayments extends Command
{
    protected $signature = 'payments:expire-pending {--hours=48}';
    protected $description = 'Закрывает брошенные платежи: «Ожидает оплаты» дольше заданного срока становится «Отменён»';

    public function handle(): int
    {
        $before = now()->subHours((int) $this->option('hours'));

        // Платёж с недавней попыткой оплаты через Robokassa не трогаем: ответ ещё может прийти
        // (если деньги придут после закрытия, платёж всё равно будет исполнен)
        $busy = fn (string $type) => \App\Models\GatewayPayment::where('payable_type', $type)->where('status', 'pending')
            ->where('created_at', '>', now()->subDay())->select('payable_id');

        $n = Payment::where('status', 'pending')->where('created_at', '<', $before)->whereNotIn('id', $busy('payment'))->update(['status' => 'failed'])
            + ExecutorPayment::where('status', 'pending')->where('created_at', '<', $before)->whereNotIn('id', $busy('executor_payment'))->update(['status' => 'failed']);

        $this->info("Закрыто неоплаченных операций: {$n}");

        return self::SUCCESS;
    }
}
