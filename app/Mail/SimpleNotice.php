<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Короткое уведомление с одной кнопкой. Текст без содержимого переписки: письмо только сообщает, что есть новое. */
class SimpleNotice extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $subjectLine,
        public string $heading,
        public string $text,
        public string $actionText,
        public string $actionUrl,
    ) {
        // письмо могли сформировать на домене админки: ссылка для пользователя — на основной сайт
        $this->actionUrl = (string) \App\Support\PublicUrl::fix($actionUrl);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
            replyTo: config('mail.reply_to') ? [new \Illuminate\Mail\Mailables\Address(config('mail.reply_to'), config('mail.from.name'))] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notice');
    }
}
