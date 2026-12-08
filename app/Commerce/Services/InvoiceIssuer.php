<?php

namespace App\Commerce\Services;

use App\Commerce\Events\InvoiceIssued;
use App\Commerce\Models\Invoice;
use App\Commerce\Models\Quote;
use Illuminate\Support\Facades\DB;

/** Issues the invoice for a paid quote: numbered, a fixed copy of its lines, once. */
class InvoiceIssuer
{
    public function __construct(private CommerceSettings $settings) {}

    public function issue(Quote $quote, int $amountPaid, string $method, ?string $reference, ?int $mpesaPaymentId = null): Invoice
    {
        $created = false;
        $invoice = DB::transaction(function () use ($quote, $amountPaid, $method, $reference, $mpesaPaymentId, &$created) {
            $existing = Invoice::query()->where('quote_id', $quote->id)->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }
            $created = true;

            return Invoice::create([
                'number' => Sequence::next('invoice'),
                'quote_id' => $quote->id,
                'mpesa_payment_id' => $mpesaPaymentId,
                'customer_name' => $quote->customer_name,
                'customer_phone' => $quote->customer_phone,
                'customer_email' => $quote->customer_email,
                'customer_kra_pin' => $quote->customer_kra_pin,
                'currency' => $quote->currency,
                'subtotal' => $quote->subtotal,
                'tax_total' => $quote->tax_total,
                'total' => $quote->total,
                'amount_paid' => $amountPaid,
                'tax_breakdown' => $quote->tax_breakdown,
                'lines' => $quote->lines()->get()->map->snapshot()->all(),
                'payment_method' => $method,
                'payment_reference' => $reference,
                'issued_at' => now(),
                // Sent to KRA once the eTIMS connection is approved (phase 3).
                'etims_status' => $this->settings->value('etims_enabled') === '1' ? 'pending' : 'not_required',
            ]);
        });

        if ($created) {
            InvoiceIssued::dispatch($invoice);
        }

        return $invoice;
    }
}
