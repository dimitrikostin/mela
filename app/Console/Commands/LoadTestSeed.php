<?php

namespace App\Console\Commands;

use App\LoadTest\Seeder;
use Illuminate\Console\Command;

class LoadTestSeed extends Command
{
    protected $signature = 'loadtest:seed {--customers=150} {--executors=150} {--companies=60} {--password=} {--out=}';
    protected $description = 'Создаёт тестовых пользователей (заказчики, исполнители, компании) с данными для нагрузочного теста и сохраняет логины в CSV';

    public function handle(): int
    {
        if (! config('loadtest.enabled')) {
            $this->error('Нагрузочный режим выключен: задайте LOADTEST_ENABLED=true в .env тестового окружения.');

            return self::FAILURE;
        }

        if (app()->isProduction() && ! \App\Support\TestMode::on()) {
            $this->error('Боевое окружение: сначала включите «Тестовый режим» в админке.');

            return self::FAILURE;
        }

        // Момент начала теста: по нему loadtest:purge убирает и побочный след (посещения, журналы, уведомления админу)
        $marker = storage_path('app/loadtest-started.txt');
        if (! is_file($marker)) {
            file_put_contents($marker, now()->toIso8601String());
        }

        $password = $this->option('password') ?: \Illuminate\Support\Str::password(14, symbols: false);
        $rows = (new Seeder($password))->run((int) $this->option('customers'), (int) $this->option('executors'), (int) $this->option('companies'),
            fn ($k, $i, $n) => $i % 50 === 0 || $i === $n ? $this->line("  {$k}: {$i}/{$n}") : null);

        $out = $this->option('out') ?: storage_path('app/loadtest-users.csv');
        $f = fopen($out, 'w');
        fputcsv($f, ['email', 'password', 'role']);
        foreach ($rows as $r) {
            fputcsv($f, $r);
        }
        fclose($f);
        @chmod($out, 0600);

        $this->info(count($rows)." пользователей создано. Список логинов: {$out} (секретный файл, не публикуйте)");

        return self::SUCCESS;
    }
}
