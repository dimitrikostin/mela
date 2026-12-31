<?php

namespace App\Mail;

use App\Models\ExecutorPayment;
use App\Models\Payment;
use App\Services\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Письмо после оплаты: счёт-квитанция сайта в PDF во вложении (та же, что скачивается в кабинете). */
class PaymentReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payment|ExecutorPayment $payment)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Оплата получена: счёт '.InvoiceService::number($this->payment).' — мена.рф',
            replyTo: config('mail.reply_to') ? [new \Illuminate\Mail\Mailables\Address(config('mail.reply_to'), config('mail.from.name'))] : [],
        );
    }

    public function content(): Content
    {
        $p = $this->payment;

        return new Content(view: 'emails.payment-receipt', with: [
            'number' => InvoiceService::number($p),
            'amount' => \App\Support\Money::format($p->amount_kopecks),
            'item' => \App\Payments\GatewayService::receiptName($p),
            'url' => $p instanceof ExecutorPayment ? \App\Support\LegacyRoute::url('me.billing') : \App\Support\LegacyRoute::url('cabinet.billing'),
        ]);
    }

    public function attachments(): array
    {
        $data = app(InvoiceService::class)->data($this->payment->fresh() ?? $this->payment);

        return [
            Attachment::fromData(fn () => Pdf::loadView('pdf.invoice', $data)->setPaper('a4')->output(), 'invoice-'.$data['number'].'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
