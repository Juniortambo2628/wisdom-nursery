<?php

namespace App\Providers;

use App\Commerce\Console\QuoteHousekeeping;
use App\Commerce\Listeners\ApplyMpesaPayment;
use App\Commerce\Services\CommerceSettings;
use App\Models\Payment;
use App\Services\Alerts\AfricasTalkingSms;
use App\Services\Alerts\WhatsApp\CloudWhatsApp;
use App\Services\Alerts\WhatsApp\LogWhatsApp;
use App\Services\Alerts\WhatsApp\WhatsAppChannel;
use App\Support\Cart;
use App\Support\NurseryCommerceSettings;
use App\Support\QuoteList;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Okjt\Kit\Payments\Mpesa\MpesaPayment;
use Okjt\Kit\Payments\Mpesa\MpesaPaymentSettled;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Cart::class);
        $this->app->scoped(QuoteList::class);
        $this->app->singleton(CommerceSettings::class, NurseryCommerceSettings::class);
        $this->app->bind(AfricasTalkingSms::class, fn () => AfricasTalkingSms::fromConfig());
        $this->app->bind(WhatsAppChannel::class, fn () => config('nursery.whatsapp_alerts.driver') === 'cloud'
            ? new CloudWhatsApp(config('nursery.whatsapp_alerts'))
            : new LogWhatsApp);
    }

    public function boot(): void
    {
        // Dashboard tables: one line per cell. Long text (plant lists, messages, notes) is cut
        // with "…" and shown in full on hover, so rows keep one height and columns stay even.
        \Filament\Tables\Columns\TextColumn::configureUsing(fn (\Filament\Tables\Columns\TextColumn $column) => $column
            ->limit(40)
            ->tooltip(function (\Filament\Tables\Columns\TextColumn $column): ?string {
                $state = $column->getState();
                $text = is_array($state) ? implode(', ', $state) : (is_scalar($state) ? (string) $state : '');

                return mb_strlen($text) > 40 ? $text : null;
            }));

        // OKJT Commerce: the kit's M-Pesa outcome pays the quote and issues the invoice.
        Event::listen(MpesaPaymentSettled::class, ApplyMpesaPayment::class);
        // A receipt number that arrives after the payment was confirmed by a status query.
        MpesaPayment::updated(function (MpesaPayment $prompt) {
            if ($prompt->wasChanged('mpesa_receipt') && $prompt->mpesa_receipt && $prompt->payable_type === (new Payment)->getMorphClass()) {
                Payment::whereKey($prompt->payable_id)->whereNull('mpesa_receipt')->update(['mpesa_receipt' => $prompt->mpesa_receipt]);
            }
        });
        if ($this->app->runningInConsole()) {
            $this->commands([QuoteHousekeeping::class]);
        }

        // Public forms and checkout (handoff 7: rate limit forms and the STK endpoint).
        RateLimiter::for('forms', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('checkout', fn (Request $r) => [
            Limit::perMinute(5)->by($r->ip()),
            Limit::perHour(30)->by($r->ip()),
        ]);
        RateLimiter::for('quote-pay', fn (Request $r) => [
            Limit::perMinute(4)->by($r->ip()),
            Limit::perHour(20)->by($r->ip()),
        ]);

        View::composer('components.layouts.site', function ($view) {
            $view->with('cartCount', app(Cart::class)->count())
                ->with('quoteCount', count(app(QuoteList::class)->raw()));
        });
    }
}
