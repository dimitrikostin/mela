<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Неподтверждённые аккаунты старше N дней (по умолчанию 7) удаляются полностью: почту никто не подтвердил,
 * пользоваться сайтом такой аккаунт не может, а персональные данные храним не дольше нужного.
 * Удаление полное (не в корзину), поэтому почта снова свободна для регистрации.
 * Не трогаем админов и аккаунты, у которых уже есть вакансии или услуги (на всякий случай — их разбирают вручную).
 */
class PruneUnverifiedUsers extends Command
{
    protected $signature = 'users:prune-unverified {--days= : Возраст аккаунта в днях} {--dry-run : Только показать, сколько удалится}';

    protected $description = 'Удалить неподтверждённые аккаунты старше N дней';

    public function handle(): int
    {
        $days = max(1, (int) ($this->option('days') ?: config('slonj.unverified_prune_days', 7)));

        $users = User::whereNull('email_verified_at')
            ->where('created_at', '<', now()->subDays($days))
            ->where('role', '!=', User::ROLE_ADMIN)
            ->whereDoesntHave('company', fn ($c) => $c->whereHas('vacancies'))
            ->whereDoesntHave('executorProfile', fn ($p) => $p->whereHas('services'))
            ->get(['id', 'role', 'created_at']);

        if ($this->option('dry-run')) {
            $this->info("Удалится неподтверждённых аккаунтов старше {$days} дн.: {$users->count()}");

            return self::SUCCESS;
        }

        $n = 0;
        foreach ($users as $u) {
            DB::transaction(fn () => $u->forceDelete()); // связанные записи удаляются каскадом в базе
            $n++;
        }

        if ($n > 0) {
            // В журнал — только число, без адресов: удаляем как раз для того, чтобы их не хранить
            \App\Models\AccessLog::record('users.prune_unverified', null, null, null, ['count' => $n, 'days' => $days]);
        }
        $this->info("Удалено неподтверждённых аккаунтов: {$n}");

        return self::SUCCESS;
    }
}
