<?php

namespace App\Commerce\Listeners;

use App\Commerce\Services\QuotePayments;
use Okjt\Kit\Payments\Mpesa\MpesaPaymentSettled;

class ApplyMpesaPayment
{
    public function __construct(private QuotePayments $payments) {}

    public function handle(MpesaPaymentSettled $event): void
    {
        $this->payments->settled($event->payment);
    }
}
