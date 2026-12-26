<?php

namespace App\Console\Commands;

use App\Mail\SimpleNotice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class MailTest extends Command
{
    protected $signature = 'mail:test {to : Адрес, на который отправить тестовое письмо}';
    protected $description = 'Проверяет настройки почты: показывает параметры и отправляет тестовое письмо сразу (без очереди)';

    public function handle(): int
    {
        $mailer = config('mail.default');
        $cfg = config("mail.mailers.{$mailer}", []);

        $this->line('Почтовый драйвер: '.$mailer);
        if (($cfg['transport'] ?? '') === 'smtp') {
            $this->line('SMTP: '.($cfg['host'] ?? '').':'.($cfg['port'] ?? '').' · схема: '.($cfg['scheme'] ?: 'авто').' · логин: '.($cfg['username'] ?: 'не задан').' · пароль: '.(($cfg['password'] ?? '') !== '' ? 'задан' : 'НЕ ЗАДАН'));
        } elseif (in_array($mailer, ['log', 'array'], true)) {
            $this->warn('Сейчас письма не уходят наружу (драйвер «'.$mailer.'»). Для реальной отправки задайте MAIL_MAILER=smtp и данные ящика в .env.');
        }
        $this->line('От кого: '.config('mail.from.name').' <'.config('mail.from.address').'>'.(config('mail.reply_to') ? ' · ответы: '.config('mail.reply_to') : ''));

        try {
            Mail::to($this->argument('to'))->send(new SimpleNotice(
                'Проверка почты мела.рф', 'Тестовое письмо',
                'Если вы видите это письмо, отправка с сайта настроена верно.', 'Открыть сайт', url('/'),
            ));
        } catch (\Throwable $e) {
            $this->error('Не удалось отправить: '.$e->getMessage());
            $this->line('Частые причины: неверный пароль или логин (нужен полный адрес ящика), не тот порт или схема (465 → smtps, 587 → без схемы), адрес отправителя не совпадает с ящиком, исходящий порт закрыт на хостинге.');

            return self::FAILURE;
        }

        $this->info('Письмо отправлено на '.$this->argument('to').'. Проверьте «Входящие» и «Спам».');

        return self::SUCCESS;
    }
}
