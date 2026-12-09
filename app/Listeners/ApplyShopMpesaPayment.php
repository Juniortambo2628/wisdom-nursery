<?php

namespace App\Listeners;

use App\Services\Mpesa\PaymentService;
use Okjt\Kit\Payments\Mpesa\MpesaPaymentSettled;

/** Shop checkout: the kit's M-Pesa outcome pays (or fails) the order's payment. */
class ApplyShopMpesaPayment
{
    public function __construct(private PaymentService $payments) {}

    public function handle(MpesaPaymentSettled $event): void
    {
        $this->payments->settled($event->payment);
    }
}
