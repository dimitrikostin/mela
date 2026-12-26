<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email} {name=Администратор} {--limited : обычный администратор без полных прав (права выдаются в Админка → Администраторы)}';
    protected $description = 'Создаёт (или обновляет) администратора платформы';

    public function handle(): int
    {
        $password = $this->secret('Пароль (минимум 8 символов)');

        if (! $password || mb_strlen($password) < 8) {
            $this->error('Пароль слишком короткий.');
            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->argument('name'), 'role' => User::ROLE_ADMIN, 'password' => $password, 'email_verified_at' => now()]
        );

        // По умолчанию — суперадмин (полный доступ ко всем разделам); --limited — без прав, их выдаёт суперадмин
        $user->forceFill(['admin_super' => ! $this->option('limited')])->save();

        $this->info("Администратор {$user->email} готов".($user->admin_super ? ' (суперадмин, все разделы).' : ' (без прав: выдайте их в Админка → Администраторы).'));

        return self::SUCCESS;
    }
}
