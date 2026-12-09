<?php

namespace App\Mail;

use App\Models\QuoteDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Confirms the collection or delivery details a customer gave after paying a quote. */
class QuoteDeliveryReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public QuoteDelivery $delivery) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->delivery->isDelivery() ? 'Delivery' : 'Collection')." details for quote {$this->delivery->quote->number}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.commerce.delivery-received');
    }
}
