<?php

namespace App\Mail;

use App\Commerce\Models\Quote;
use App\Commerce\Services\Documents;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The priced quote, with its PDF and the Pay with M-Pesa link. $reminder: the "expires soon" version. */
class QuoteReady extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Quote $quote, public bool $reminder = false) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->reminder
            ? "Reminder: your quote {$this->quote->number} expires on {$this->quote->valid_until?->format('j M')}"
            : "Your quote {$this->quote->number} from Wisdom Propagation Nursery");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.commerce.quote');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => app(Documents::class)->quotePdf($this->quote), "{$this->quote->number}.pdf")->withMime('application/pdf')];
    }
}
