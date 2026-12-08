<?php

namespace App\Commerce\Services;

use App\Commerce\Events\QuotePaid;
use App\Commerce\Events\QuotePaymentFailed;
use App\Commerce\Models\Invoice;
use App\Commerce\Models\Quote;
use App\Commerce\Models\QuoteStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Okjt\Kit\Payments\Mpesa\Mpesa;
use Okjt\Kit\Payments\Mpesa\MpesaException;
use Okjt\Kit\Payments\Mpesa\MpesaPayment;

/**
 * Paying a quote with the kit's M-Pesa prompt, and applying the outcome:
 * paid → the quote is marked paid and the invoice issued; anything else →
 * the customer is told why and can try again.
 */
class QuotePayments
{
    public function __construct(private Mpesa $mpesa, private InvoiceIssuer $invoices) {}

    /** @throws MpesaException */
    public function start(Quote $quote, string $phone): MpesaPayment
    {
        if ($quote->status === QuoteStatus::Paid || $quote->status === QuoteStatus::Fulfilled) {
            throw new MpesaException('This quote is already paid.', 409);
        }
        if (! $quote->isPayable()) {
            throw new MpesaException($quote->isExpired()
                ? 'This quote has expired. Please ask us for an updated quote.'
                : 'This quote can\'t be paid online. Please contact us.', 410);
        }
        if ($pending = $quote->pendingPayment()) {
            if ($pending->created_at->gt(now()->subMinutes(2))) {
                throw new MpesaException('A payment prompt was just sent. Check your phone, or wait two minutes to try again.', 429);
            }
        }

        $quote->update(['last_payment_error' => null]);

        return $this->mpesa->start($phone, $quote->payableAmount(), $quote->number, 'Quote '.$quote->number, $quote, ['quote' => $quote->number]);
    }

    /** The kit's M-Pesa outcome for a prompt on a quote. */
    public function settled(MpesaPayment $payment): void
    {
        $quote = $payment->payable;
        if (! $quote instanceof Quote) {
            return;
        }

        if ($payment->isPaid()) {
            $this->markPaid($quote, $payment->amount, 'mpesa', $payment->mpesa_receipt, $payment->id);

            return;
        }

        if ($payment->status !== MpesaPayment::PENDING && $quote->status === QuoteStatus::Sent) {
            $reason = self::reason($payment);
            $quote->update(['last_payment_error' => $reason]);
            QuotePaymentFailed::dispatch($quote, $payment, $reason);
        }
    }

    /** Mark a quote paid (from M-Pesa, or a code staff entered) and issue its invoice. */
    public function markPaid(Quote $quote, int $amountKes, string $method, ?string $reference, ?int $mpesaPaymentId = null): Invoice
    {
        $justPaid = false;
        DB::transaction(function () use ($quote, &$justPaid) {
            $locked = Quote::query()->whereKey($quote->id)->lockForUpdate()->first();
            if (! in_array($locked->status, [QuoteStatus::Paid, QuoteStatus::Fulfilled], true)) {
                $locked->update(['status' => QuoteStatus::Paid, 'paid_at' => now(), 'last_payment_error' => null]);
                $justPaid = true;
            }
        });
        $quote->refresh();

        if (! $justPaid && $quote->invoice && $quote->invoice->mpesa_payment_id !== $mpesaPaymentId && $mpesaPaymentId) {
            // Paid twice: keep the money's record and flag it for staff to refund or credit.
            Log::warning('Quote paid more than once', ['quote' => $quote->number, 'payment' => $mpesaPaymentId]);
            $quote->update(['internal_notes' => trim(($quote->internal_notes ? $quote->internal_notes."\n" : '')
                ."Second payment received ({$reference}, KES {$amountKes}) on ".now()->format('j M Y H:i').'. Refund or credit it.')]);
        }

        $invoice = $this->invoices->issue($quote, $amountKes * 100, $method, $reference, $mpesaPaymentId);
        if ($justPaid) {
            QuotePaid::dispatch($quote);
        }

        return $invoice;
    }

    /** Plain words for why a prompt didn't go through. */
    public static function reason(MpesaPayment $payment): string
    {
        return match (true) {
            $payment->status === MpesaPayment::CANCELLED => 'The payment was cancelled on the phone.',
            $payment->status === MpesaPayment::TIMED_OUT => 'The prompt timed out before the PIN was entered.',
            $payment->result_code === '1' => 'The M-Pesa balance was not enough for this payment.',
            $payment->result_code === '2001' => 'The M-Pesa PIN entered was wrong.',
            $payment->result_desc === 'Amount mismatch' => 'The amount paid did not match the quote. Please contact us.',
            default => 'M-Pesa could not complete the payment.',
        };
    }
}
