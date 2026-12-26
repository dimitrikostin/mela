<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\View;

/** Складывает HTML всех писем с тестовыми данными в storage/app/mail-preview, чтобы посмотреть их в браузере. */
class MailPreview extends Command
{
    protected $signature = 'mail:preview';
    protected $description = 'Собрать HTML-превью писем в storage/app/mail-preview';

    public function handle(): int
    {
        $dir = storage_path('app/mail-preview');
        @mkdir($dir, 0775, true);

        $samples = [
            'verify-email' => ['url' => url('/email/verify/01j0000000000000000000000/abc?signature=demo'), 'name' => 'Дмитрий', 'hours' => 48],
            'reset-password' => ['url' => url('/reset-password/demo-token?email=user@example.ru'), 'email' => 'user@example.ru', 'minutes' => 60],
            'login-code' => ['code' => '4821', 'minutes' => 10],
            'notice' => ['subjectLine' => 'Тема', 'heading' => 'Новое сообщение в чате', 'text' => 'Исполнитель ответил на ваше сообщение. Откройте чат, чтобы прочитать ответ.', 'actionText' => 'Открыть чат', 'actionUrl' => url('/me/chats')],
        ];

        foreach ($samples as $name => $data) {
            file_put_contents("{$dir}/{$name}.html", View::make("emails.{$name}", $data)->render());
            $this->line("{$dir}/{$name}.html");
        }

        return self::SUCCESS;
    }
}
