<?php

namespace App\Commerce\Events;

use App\Commerce\Models\Invoice;
use Illuminate\Foundation\Events\Dispatchable;

class InvoiceIssued
{
    use Dispatchable;

    public function __construct(public Invoice $invoice) {}
}
