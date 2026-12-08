<?php

namespace App\Listeners;

use App\Commerce\Events\QuoteExpiring;
use App\Commerce\Events\QuoteSent;
use App\Enums\QuoteStatus as RequestStatus;
use App\Mail\QuoteReady;
use App\Models\QuoteRequest;
use App\Services\Alerts\AlertDispatcher;
use Illuminate\Support\Facades\Mail;

/** Sends a quote (or its reminder) to the customer by email with the PDF, and by SMS with the pay link. */
class DeliverQuote
{
    public function __construct(private AlertDispatcher $alerts) {}

    public function handle(QuoteSent|QuoteExpiring $event): void
    {
        $quote = $event->quote->loadMissing('lines');
        $reminder = $event instanceof QuoteExpiring;

        if ($quote->customer_email) {
            Mail::to($quote->customer_email, $quote->customer_name)->queue(new QuoteReady($quote, $reminder));
        }
        if ($quote->customer_phone) {
            $text = $reminder
                ? "Reminder: your Wisdom Nursery quote {$quote->number} (".ksh($quote->payableAmount()).") expires on {$quote->valid_until?->format('j M')}. Pay by M-Pesa: {$quote->payUrl()}"
                : "Your Wisdom Nursery quote {$quote->number} is ready: ".ksh($quote->payableAmount()).". View and pay by M-Pesa: {$quote->payUrl()}";
            $this->alerts->smsToCustomer($quote->customer_phone, $reminder ? 'quote_reminder' : 'quote_sent', $quote, $text);
        }

        if (! $reminder && $quote->source instanceof QuoteRequest && $quote->source->status === RequestStatus::New) {
            $quote->source->update(['status' => RequestStatus::Replied]);
        }
    }
}
