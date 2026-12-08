<?php

namespace App\Listeners;

use App\Events\QuoteRequested;
use App\Mail\QuoteRequestReceived;
use App\Services\Alerts\AlertDispatcher;
use Illuminate\Support\Facades\Mail;

/** Tells the customer at once that their quote request arrived: by email, or by SMS when they gave no email. */
class SendQuoteAcknowledgement
{
    public function __construct(private AlertDispatcher $alerts) {}

    public function handle(QuoteRequested $event): void
    {
        $request = $event->quote->loadMissing('items');

        if ($request->email) {
            Mail::to($request->email, $request->name)->queue(new QuoteRequestReceived($request));
        } elseif ($request->phone) {
            $this->alerts->smsToCustomer($request->phone, 'quote_acknowledged', $request,
                "Wisdom Propagation Nursery: we've received your quote request Q-{$request->id}. We'll reply with prices, usually the same working day.");
        }
    }
}
