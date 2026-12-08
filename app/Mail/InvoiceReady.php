<?php

namespace App\Mail;

use App\Commerce\Models\Invoice;
use App\Commerce\Services\Documents;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Payment received: the invoice, marked paid. */
class InvoiceReady extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Payment received: invoice {$this->invoice->number}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.commerce.invoice');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => app(Documents::class)->invoicePdf($this->invoice), "{$this->invoice->number}.pdf")->withMime('application/pdf')];
    }
}
