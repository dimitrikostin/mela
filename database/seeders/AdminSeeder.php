<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /** Bcrypt-хеш тестового пароля для локальной разработки (сам пароль в коде не хранится). */
    private const LOCAL_PASSWORD_HASH = '$2y$12$jKgKCZcq5t8iRTsS3qO9ROsWYNqDZAh3PmbhlbTvp.V3ci0JNFbNW';

    public function run(): void
    {
        $local = app()->environment('local');
        $password = env('ADMIN_PASSWORD');

        // Если ADMIN_EMAIL не задан или пуст — локально берём admin@mela.local
        $email = env('ADMIN_EMAIL') ?: ($local ? 'admin@mela.local' : 'admin@xn--80ajuf.xn--p1ai');

        if ($password) {
            $hash = Hash::make($password);
        } elseif ($local) {
            $hash = self::LOCAL_PASSWORD_HASH;
        } else {
            $this->command?->warn('ADMIN_PASSWORD не задан — администратор не создан (создайте: php artisan admin:create).');
            return;
        }

        DB::table('users')->updateOrInsert(['email' => $email], [
            'name' => 'Администратор',
            'role' => 'admin',
            'admin_super' => true,
            'password' => $hash,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->command?->info("Администратор: {$email}");
    }
}
