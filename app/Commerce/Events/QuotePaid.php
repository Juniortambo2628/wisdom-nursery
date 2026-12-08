<?php

namespace App\Commerce\Events;

use App\Commerce\Models\Quote;
use Illuminate\Foundation\Events\Dispatchable;

class QuotePaid
{
    use Dispatchable;

    public function __construct(public Quote $quote) {}
}
