<?php

namespace App\Commerce\Console;

use App\Commerce\Events\QuoteExpiring;
use App\Commerce\Models\Quote;
use App\Commerce\Models\QuoteStatus;
use Illuminate\Console\Command;

/** Daily: remind customers before a quote expires, and expire the ones past their date. */
class QuoteHousekeeping extends Command
{
    protected $signature = 'commerce:quotes';

    protected $description = 'Send quote reminders and expire unpaid quotes past their date';

    public function handle(): int
    {
        $days = (int) config('commerce.reminder_days_before', 1);
        $reminded = 0;
        Quote::query()->where('status', QuoteStatus::Sent)->whereNull('reminded_at')
            ->whereDate('valid_until', '<=', now()->addDays($days)->toDateString())
            ->whereDate('valid_until', '>=', now()->toDateString())
            ->whereDate('sent_at', '<', now()->toDateString())
            ->each(function (Quote $quote) use (&$reminded) {
                $quote->update(['reminded_at' => now()]);
                QuoteExpiring::dispatch($quote);
                $reminded++;
            });

        $expired = Quote::query()->where('status', QuoteStatus::Sent)
            ->whereDate('valid_until', '<', now()->toDateString())
            ->update(['status' => QuoteStatus::Expired->value, 'updated_at' => now()]);

        $this->info("Reminded {$reminded}, expired {$expired}.");

        return self::SUCCESS;
    }
}
