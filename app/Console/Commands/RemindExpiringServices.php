<?php

namespace App\Console\Commands;

use App\Models\ExecutorService;
use App\Services\Notifier;
use Illuminate\Console\Command;

class RemindExpiringServices extends Command
{
    protected $signature = 'services:remind';
    protected $description = 'Напоминает исполнителям об окончании публикации услуги: за 14, 7, 3 и 1 день, затем сообщает, что срок закончился';

    /** Пороги в днях, от дальнего к ближнему. */
    private const STEPS = [14, 7, 3, 1];

    public function handle(Notifier $notifier): int
    {
        $sent = 0;

        ExecutorService::with('profile.user')
            ->where('moderation_status', 'approved')->where('is_blocked', false)
            ->whereNotNull('paid_until')
            ->where('paid_until', '<=', now()->addDays(self::STEPS[0]))
            ->where('paid_until', '>', now()->subDays(3)) // давно закончившиеся не трогаем
            ->chunkById(100, function ($services) use ($notifier, &$sent) {
                foreach ($services as $s) {
                    $user = $s->profile?->user;
                    if (! $user || $s->profile->status !== 'approved') {
                        continue;
                    }

                    // paid_until изменился (продление) — счёт напоминаний начинается заново
                    $sameTerm = $s->expiry_notice_for && $s->expiry_notice_for->timestamp === $s->paid_until->timestamp;
                    $done = $sameTerm ? $s->expiry_notice_days : null; // уже отправленный порог; 0 — «закончилась»

                    if ($s->paid_until->lte(now())) {
                        if ($done === 0) {
                            continue;
                        }
                        $notifier->notify($user, 'warning', 'Публикация услуги закончилась',
                            "Услуга «{$s->title}» снята с публикации: срок закончился {$s->paid_until->format('d.m.Y')}, а продление не оплачено. В каталоге её больше не видно. Чтобы вернуть, опубликуйте её снова.",
                            \App\Support\LegacyRoute::url('me.billing', ['service' => $s->id], false), 'Опубликовать снова');
                        $this->mark($s, 0);
                        $sent++;
                        continue;
                    }

                    $left = now()->diffInDays($s->paid_until, false); // дробное число дней
                    $step = collect(self::STEPS)->last(fn ($d) => $left <= $d);

                    // Каждый порог — один раз; если задержка пропустила порог, шлём ближайший актуальный
                    if ($step === null || ($done !== null && $done <= $step)) {
                        continue;
                    }

                    $days = max(1, (int) ceil($left));
                    $notifier->notify($user, 'warning', "Публикация услуги закончится через {$days} ".trans_choice('день|дня|дней', $days),
                        "Услуга «{$s->title}» будет снята с публикации {$s->paid_until->format('d.m.Y')}. Чтобы она осталась в каталоге, продлите публикацию: срок прибавится к текущему.",
                        \App\Support\LegacyRoute::url('me.billing', ['service' => $s->id], false), 'Продлить');
                    $this->mark($s, $step);
                    $sent++;
                }
            });

        $this->info("Отправлено напоминаний: {$sent}");

        return self::SUCCESS;
    }

    private function mark(ExecutorService $s, int $days): void
    {
        ExecutorService::whereKey($s->id)->update(['expiry_notice_days' => $days, 'expiry_notice_for' => $s->paid_until]);
    }
}
