<?php

namespace App\Mail;

use App\Models\QuoteRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent at once to a customer who asks for a quote. */
class QuoteRequestReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public QuoteRequest $request) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "We've received your quote request Q-{$this->request->id}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.commerce.request-received');
    }
}
