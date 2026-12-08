<?php

namespace App\Commerce\Services;

use App\Commerce\Events\QuoteSent;
use App\Commerce\Models\Quote;
use App\Commerce\Models\QuoteStatus;
use App\Commerce\Tax\TaxEngine;
use InvalidArgumentException;

/** Sends a quote: fixes its totals and validity, marks it sent, and lets the site deliver it. */
class QuoteSender
{
    public function __construct(private TaxEngine $tax, private CommerceSettings $settings) {}

    public function send(Quote $quote): Quote
    {
        if (in_array($quote->status, [QuoteStatus::Paid, QuoteStatus::Fulfilled, QuoteStatus::Cancelled], true)) {
            throw new InvalidArgumentException('This quote can no longer be sent.');
        }
        $quote = $this->tax->apply($quote);
        if ($quote->lines->isEmpty() || $quote->total <= 0) {
            throw new InvalidArgumentException('Add at least one priced line before sending.');
        }
        if (! $quote->customer_email && ! $quote->customer_phone) {
            throw new InvalidArgumentException('Add the customer\'s email or phone number before sending.');
        }

        $validUntil = $quote->valid_until && ! $quote->isExpired() && $quote->status === QuoteStatus::Sent
            ? $quote->valid_until
            : now()->addDays($this->settings->quoteValidDays())->startOfDay();

        $quote->update(['status' => QuoteStatus::Sent, 'sent_at' => now(), 'valid_until' => $validUntil, 'reminded_at' => null, 'last_payment_error' => null]);
        QuoteSent::dispatch($quote);

        return $quote;
    }
}
