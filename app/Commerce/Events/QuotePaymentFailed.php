<?php

namespace App\Commerce\Events;

use App\Commerce\Models\Quote;
use Illuminate\Foundation\Events\Dispatchable;
use Okjt\Kit\Payments\Mpesa\MpesaPayment;

class QuotePaymentFailed
{
    use Dispatchable;

    public function __construct(public Quote $quote, public MpesaPayment $payment, public string $reason) {}
}
