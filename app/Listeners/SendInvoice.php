<?php

namespace App\Listeners;

use App\Commerce\Events\InvoiceIssued;
use App\Mail\InvoiceReady;
use App\Services\Alerts\AlertDispatcher;
use Illuminate\Support\Facades\Mail;

/** Emails the invoice once a quote is paid, and texts a short receipt. */
class SendInvoice
{
    public function __construct(private AlertDispatcher $alerts) {}

    public function handle(InvoiceIssued $event): void
    {
        $invoice = $event->invoice;

        if ($invoice->customer_email) {
            Mail::to($invoice->customer_email, $invoice->customer_name)->queue(new InvoiceReady($invoice));
            $invoice->update(['emailed_at' => now()]);
        }
        if ($invoice->customer_phone) {
            $this->alerts->smsToCustomer($invoice->customer_phone, 'invoice_issued', $invoice,
                'Wisdom Nursery: payment of '.money($invoice->amount_paid).' received'.($invoice->payment_reference ? " ({$invoice->payment_reference})" : '')
                .". Invoice {$invoice->number}. Thank you! We'll be in touch about your plants.");
        }
    }
}
