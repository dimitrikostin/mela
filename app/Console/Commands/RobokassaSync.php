<?php

namespace App\Console\Commands;

use App\Models\GatewayPayment;
use App\Models\GatewayRefund;
use App\Payments\GatewayService;
use Illuminate\Console\Command;

/**
 * Зависшие операции Robokassa: спрашиваем статус у Robokassa (OpStateExt) для попыток, по которым не пришло
 * уведомление ResultURL, и статус возвратов. Запускается планировщиком каждые 5 минут.
 */
class RobokassaSync extends Command
{
    protected $signature = 'payments:robokassa-sync {--inv= : проверить одну попытку по InvId}';
    protected $description = 'Проверяет у Robokassa статус неподтверждённых оплат и возвратов';

    public function handle(GatewayService $gateway): int
    {
        if ($inv = $this->option('inv')) {
            $gp = GatewayPayment::find((int) $inv);

            if (! $gp) {
                $this->error('Попытка оплаты с InvId '.$inv.' не найдена.');

                return self::FAILURE;
            }

            $this->info('InvId '.$gp->id.': '.$gateway->sync($gp).' (код состояния '.($gp->fresh()->state_code ?? '—').')');

            return self::SUCCESS;
        }

        // Ждём 3 минуты после создания (обычно приходит ResultURL), проверяем не дольше 7 дней.
        // Частота: первые 2 часа — каждый запуск, дальше — раз в час
        $n = 0;
        GatewayPayment::where('status', 'pending')
            ->whereBetween('created_at', [now()->subDays(7), now()->subMinutes(3)])
            ->where(fn ($q) => $q->whereNull('checked_at')
                ->orWhere('created_at', '>', now()->subHours(2))
                ->orWhere('checked_at', '<', now()->subHour()))
            ->orderBy('id')->limit(200)->get()
            ->each(function (GatewayPayment $gp) use ($gateway, &$n) {
                $gateway->sync($gp);
                $n++;
            });

        $r = 0;
        GatewayRefund::where('status', 'processing')->whereNotNull('request_id')
            ->where('created_at', '>', now()->subDays(30))
            ->orderBy('id')->limit(100)->get()
            ->each(function (GatewayRefund $refund) use ($gateway, &$r) {
                $gateway->syncRefund($refund);
                $r++;
            });

        $this->info("Проверено оплат: {$n}, возвратов: {$r}");

        return self::SUCCESS;
    }
}
