<?php

namespace App\Commerce\Events;

use App\Commerce\Models\Quote;
use Illuminate\Foundation\Events\Dispatchable;

class QuoteSent
{
    use Dispatchable;

    public function __construct(public Quote $quote) {}
}
