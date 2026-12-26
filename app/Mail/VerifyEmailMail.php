<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Письмо со ссылкой подтверждения почты при регистрации. Кода входа в нём нет: код приходит при первом входе. */
class VerifyEmailMail extends Mailable
{
    public function __construct(public string $url, public ?string $name, public int $hours)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Подтвердите почту на '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.verify-email');
    }
}
