<?php

namespace App\Listeners;

use App\Commerce\Events\QuotePaid;
use App\Enums\QuoteStatus as RequestStatus;
use App\Models\QuoteRequest;
use App\Services\Alerts\AlertDispatcher;
use App\Support\Phone;

/** Tells the team a quote was paid, and marks the original request won. */
class AlertTeamQuotePaid
{
    public function __construct(private AlertDispatcher $alerts) {}

    public function handle(QuotePaid $event): void
    {
        $quote = $event->quote->loadMissing('lines', 'invoice');
        $receipt = $quote->invoice?->payment_reference ?? '-';
        $customer = trim($quote->customer_name.' '.($quote->customer_phone ? Phone::display($quote->customer_phone) : ''));

        $text = implode("\n", array_filter([
            "QUOTE {$quote->number} · PAID ".money($quote->total),
            $customer,
            ...$quote->lines->map(fn ($l) => number_format($l->quantity)." × {$l->description}")->all(),
            $quote->location ? "Deliver to: {$quote->location}" : null,
            "M-Pesa {$receipt}",
        ]));

        $this->alerts->toTeam('quote_paid', $quote, $text, "Quote {$quote->number} paid (".money($quote->total).')',
            config('nursery.whatsapp_alerts.templates.order_paid'), [$quote->number, money($quote->total), $receipt, $customer]);

        if ($quote->source instanceof QuoteRequest) {
            $quote->source->update(['status' => RequestStatus::Won]);
        }
    }
}
