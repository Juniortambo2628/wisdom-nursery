<?php

use App\Commerce\Models\Invoice;
use App\Commerce\Models\PricePreset;
use App\Commerce\Models\Quote;
use App\Commerce\Models\QuoteStatus;
use App\Commerce\Services\Documents;
use App\Commerce\Services\QuoteBuilder;
use App\Commerce\Services\QuotePayments;
use App\Commerce\Services\QuoteSender;
use App\Commerce\Tax\TaxClass;
use App\Commerce\Tax\TaxEngine;
use App\Enums\QuoteStatus as RequestStatus;
use App\Filament\Pages\MpesaSetup;
use App\Filament\Resources\QuoteRequestResource\Pages\ManageQuoteRequests;
use App\Filament\Resources\QuoteResource\Pages\EditQuote;
use App\Filament\Resources\QuoteResource\Pages\ListQuotes;
use App\Jobs\SendAlert;
use App\Mail\InvoiceReady;
use App\Mail\QuoteDeliveryReceived;
use App\Mail\QuoteReady;
use App\Mail\QuoteRequestReceived;
use App\Models\AlertRecipient;
use App\Models\Plant;
use App\Models\QuoteDelivery;
use App\Models\QuoteRequest;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DemoPlantSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Okjt\Kit\Payments\Mpesa\FakeMpesaGateway;
use Okjt\Kit\Payments\Mpesa\MpesaAccount;
use Okjt\Kit\Payments\Mpesa\MpesaGateway;

beforeEach(function () {
    $this->seed();
    $this->seed(DemoPlantSeeder::class);
    Mail::fake();
    Queue::fake();
    config(['okjt.mpesa.consumer_key' => 'key', 'okjt.mpesa.consumer_secret' => 'secret', 'okjt.mpesa.shortcode' => '174379', 'okjt.mpesa.passkey' => 'pass']);
    $this->app->instance(MpesaGateway::class, $this->mpesa = new FakeMpesaGateway);
    $this->plant = Plant::where('slug', 'grevillea-robusta')->first();
});

function makeRequest(array $attrs = []): QuoteRequest
{
    $request = QuoteRequest::create($attrs + ['name' => 'Mary Wanjiku', 'phone' => '254712345678', 'email' => 'mary@example.com', 'location' => 'Kitui']);
    $request->items()->create(['plant_id' => Plant::where('slug', 'grevillea-robusta')->value('id'), 'plant_name' => 'Grevillea Robusta', 'quantity' => 2000]);

    return $request;
}

function sentQuote(int $unitPriceCents = 5000, int $qty = 100): Quote
{
    $quote = app(QuoteBuilder::class)->draft(['name' => 'Mary Wanjiku', 'phone' => '254712345678', 'email' => 'mary@example.com'],
        [['sellable' => Plant::where('slug', 'grevillea-robusta')->first(), 'quantity' => $qty]]);
    $quote->lines()->update(['unit_price' => $unitPriceCents]);

    return app(QuoteSender::class)->send($quote->refresh());
}

it('acknowledges a quote request by email at once', function () {
    $this->post('/quote', ['name' => 'Farm', 'phone' => '0712345678', 'email' => 'farm@example.com', 'plants' => 'Neem', 'quantity' => 500, '_ts' => time() - 10]);
    Mail::assertQueued(QuoteRequestReceived::class, fn ($m) => $m->hasTo('farm@example.com'));
});

it('builds a draft quote from a request with starting prices from the presets', function () {
    PricePreset::create(['sellable_type' => $this->plant->getMorphClass(), 'sellable_id' => $this->plant->id, 'label' => '1,000 or more', 'unit' => 'per seedling', 'min_price' => 4500, 'max_price' => 6000, 'min_qty' => 1000]);
    $request = makeRequest();

    $quote = app(QuoteBuilder::class)->draft(['name' => $request->name, 'phone' => $request->phone], $request->items->map(fn ($i) => ['sellable' => $i->plant, 'quantity' => $i->quantity]), $request);

    expect($quote->number)->toBe('WQ-'.now()->year.'-0001')
        ->and($quote->status)->toBe(QuoteStatus::Draft)
        ->and($quote->lines->sole())->unit_price->toBe(4500)->quantity->toBe(2000)->tax_class->toBe(TaxClass::Zero)
        ->and($quote->total)->toBe(9_000_000)
        ->and($quote->source->is($request))->toBeTrue();
});

it('adds VAT only when switched on and the nursery is VAT-registered', function () {
    $engine = app(TaxEngine::class);
    $lines = [['quantity' => 2, 'unit_price' => 100_000, 'tax_class' => 'standard'], ['quantity' => 10, 'unit_price' => 5000, 'tax_class' => 'zero']];

    expect($engine->totals($lines, true)['tax_total'])->toBe(0); // not registered

    Setting::put('commerce_vat_registered', '1');
    $with = app(TaxEngine::class)->totals($lines, true);
    expect($with['subtotal'])->toBe(250_000)->and($with['tax_total'])->toBe(32_000)->and($with['total'])->toBe(282_000)
        ->and(collect($with['breakdown'])->pluck('label')->all())->toBe(['VAT 16%', 'VAT 0%'])
        ->and(app(TaxEngine::class)->totals($lines, false)['tax_total'])->toBe(0);
});

it('sends a quote by email with its PDF and by SMS with the pay link', function () {
    $request = makeRequest();
    $quote = app(QuoteBuilder::class)->draft(['name' => 'Mary', 'phone' => '254712345678', 'email' => 'mary@example.com'], [['sellable' => $this->plant, 'quantity' => 10]], $request);
    $quote->lines()->update(['unit_price' => 5000]);

    app(QuoteSender::class)->send($quote->refresh());

    expect($quote->fresh())->status->toBe(QuoteStatus::Sent)->valid_until->toDateString()->toBe(now()->addDays(7)->toDateString())
        ->and($request->fresh()->status)->toBe(RequestStatus::Replied);
    Mail::assertQueued(QuoteReady::class, fn ($m) => $m->hasTo('mary@example.com') && count($m->attachments()) === 1);
    Queue::assertPushed(SendAlert::class, fn ($j) => $j->event === 'quote_sent' && str_contains($j->body, $quote->payUrl()));
});

it('will not send an unpriced quote', function () {
    $quote = app(QuoteBuilder::class)->draft(['name' => 'X', 'phone' => '254712345678'], [['description' => 'Something', 'quantity' => 1]]);
    app(QuoteSender::class)->send($quote);
})->throws(InvalidArgumentException::class, 'Add at least one priced line');

it('takes an M-Pesa payment on the quote page, issues the invoice and tells everyone', function () {
    AlertRecipient::create(['name' => 'Manager', 'phone' => '254700111222', 'channels' => ['sms']]);
    $request = makeRequest();
    $quote = sentQuote();
    $quote->update(['source_type' => $request->getMorphClass(), 'source_id' => $request->id]);

    $this->get("/q/{$quote->pay_token}")->assertOk()->assertSee('Pay KSh 5,000')->assertSee($quote->number);
    expect($quote->fresh()->viewed_at)->not->toBeNull();

    $this->post("/q/{$quote->pay_token}/pay", ['phone' => '0712 345 678'])->assertRedirect("/q/{$quote->pay_token}");
    expect($this->mpesa->pushes)->toHaveCount(1)
        ->and($this->mpesa->pushes[0])->amount->toBe(5000)->phone->toBe('254712345678');
    $this->get("/q/{$quote->pay_token}")->assertSee('Check your phone');
    $this->getJson("/q/{$quote->pay_token}/status")->assertJson(['paid' => false, 'payment_status' => 'pending']);

    // Safaricom's callback, at the address the kit gave the prompt.
    $path = parse_url($this->mpesa->pushes[0]['callback_url'], PHP_URL_PATH);
    expect($path)->toStartWith('/api/commerce/mpesa/callback/');
    $this->postJson($path, $this->mpesa->callbackBody(0, 5000, 'TKA1B2C3D4'))->assertOk()->assertJson(['ResultCode' => 0]);

    $quote->refresh();
    $invoice = Invoice::sole();
    expect($quote->status)->toBe(QuoteStatus::Paid)
        ->and($invoice)->number->toBe('WN-INV-'.now()->year.'-0001')->amount_paid->toBe(500_000)->payment_reference->toBe('TKA1B2C3D4')
        ->and($invoice->lines)->toHaveCount(1)
        ->and($request->fresh()->status)->toBe(RequestStatus::Won);
    Mail::assertQueued(InvoiceReady::class, fn ($m) => $m->hasTo('mary@example.com'));
    Queue::assertPushed(SendAlert::class, fn ($j) => $j->event === 'invoice_issued');
    Queue::assertPushed(SendAlert::class, fn ($j) => $j->event === 'quote_paid' && str_contains($j->body, 'TKA1B2C3D4'));
    $this->getJson("/q/{$quote->pay_token}/status")->assertJson(['paid' => true]);
    $this->get("/q/{$quote->pay_token}")->assertSee('Payment received')->assertSee($invoice->number);
    $this->get("/q/{$quote->pay_token}/invoice.pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');

    // A repeated callback changes nothing.
    $this->postJson($path, $this->mpesa->callbackBody(0, 5000, 'TKA1B2C3D4'))->assertOk();
    expect(Invoice::count())->toBe(1);
});

it('explains a failed payment and lets the customer try again', function () {
    $quote = sentQuote();
    $this->post("/q/{$quote->pay_token}/pay", ['phone' => '0712345678']);
    $path = parse_url($this->mpesa->pushes[0]['callback_url'], PHP_URL_PATH);

    $this->postJson($path, $this->mpesa->callbackBody(1032));

    expect($quote->fresh())->status->toBe(QuoteStatus::Sent)->last_payment_error->toBe('The payment was cancelled on the phone.');
    $this->get("/q/{$quote->pay_token}")->assertSee("The payment didn't go through", false)->assertSee('Send prompt again');
    expect(Invoice::count())->toBe(0);
});

it('refuses to pay an expired or draft quote', function () {
    $quote = sentQuote();
    $quote->update(['valid_until' => now()->subDays(2)]);
    $this->post("/q/{$quote->pay_token}/pay", ['phone' => '0712345678'])->assertSessionHasErrors('phone');
    $this->get("/q/{$quote->pay_token}")->assertSee('Quote expired');
    expect($this->mpesa->pushes)->toBeEmpty();

    $draft = app(QuoteBuilder::class)->draft(['name' => 'X'], [['sellable' => $this->plant, 'quantity' => 1]]);
    $this->get("/q/{$draft->pay_token}")->assertNotFound();
    $this->get('/q/'.str_repeat('a', 40))->assertNotFound();
});

it('records a payment staff confirm by hand', function () {
    $quote = sentQuote();
    app(QuotePayments::class)->markPaid($quote, 5000, 'mpesa_manual', 'SKL4H7ABCD');

    expect($quote->fresh()->status)->toBe(QuoteStatus::Paid)->and(Invoice::sole()->payment_method)->toBe('mpesa_manual');
});

it('reminds before expiry and expires overdue quotes', function () {
    $soon = sentQuote();
    $soon->update(['sent_at' => now()->subDays(6), 'valid_until' => now()->addDay()]);
    $old = sentQuote();
    $old->update(['valid_until' => now()->subDay()]);

    $this->artisan('commerce:quotes')->assertSuccessful();

    expect($soon->fresh()->reminded_at)->not->toBeNull()->and($old->fresh()->status)->toBe(QuoteStatus::Expired);
    Mail::assertQueued(QuoteReady::class, fn ($m) => $m->reminder && $m->quote->is($soon));
});

it('renders quote and invoice PDFs', function () {
    $quote = sentQuote();
    expect(app(Documents::class)->quotePdf($quote))->toStartWith('%PDF');
    $invoice = app(QuotePayments::class)->markPaid($quote, 5000, 'mpesa_manual', 'SKL4H7ABCD');
    expect(app(Documents::class)->invoicePdf($invoice))->toStartWith('%PDF');
});

it('lets staff build, price and send a quote from the dashboard', function () {
    $this->actingAs(User::factory()->create());
    $request = makeRequest();

    Livewire::test(ManageQuoteRequests::class)->callTableAction('build_quote', $request);
    $quote = Quote::sole();
    $line = $quote->lines->sole();

    $component = Livewire::test(EditQuote::class, ['record' => $quote->getRouteKey()]);
    $state = $component->get('data.lines');
    $key = array_key_first($state);
    $component->set("data.lines.{$key}.unit_price", 55)->call('save')->assertHasNoFormErrors();
    expect($line->fresh()->unit_price)->toBe(5500)->and($quote->fresh()->total)->toBe(11_000_000);

    $component->callAction('send');
    expect($quote->fresh()->status)->toBe(QuoteStatus::Sent);
    Mail::assertQueued(QuoteReady::class);

    foreach (['/admin/quotes', '/admin/quotes/create', "/admin/quotes/{$quote->id}/edit", '/admin/mpesa-setup', '/admin/site-settings', '/admin/plants/'.$this->plant->slug.'/edit'] as $url) {
        $this->get($url)->assertOk();
    }
    Livewire::test(ListQuotes::class)->assertCanSeeTableRecords([$quote]);
});

it('saves M-Pesa details from the setup page, encrypted', function () {
    $this->actingAs(User::factory()->create());
    Http::fake(['*/oauth/v1/generate*' => Http::response(['access_token' => 't', 'expires_in' => 3599])]);

    Livewire::test(MpesaSetup::class)
        ->fillForm(['on' => true, 'env' => 'sandbox', 'type' => 'paybill', 'consumer_key' => 'abc', 'consumer_secret' => 'sec', 'shortcode' => '174379', 'passkey' => 'pk'])
        ->call('save')->assertHasNoFormErrors()->assertNotified('Saved. Safaricom accepted the keys.');

    $row = MpesaAccount::forApp();
    expect($row->consumer_secret)->toBe('sec')->and($row->passkey)->toBe('pk')
        ->and(DB::table('okjt_mpesa_accounts')->value('passkey'))->not->toBe('pk');
});

it('takes delivery details with a map pin after payment, emails the customer and alerts the team', function () {
    AlertRecipient::create(['name' => 'Aldo', 'phone' => '254700000001', 'email' => 'aldo@example.com', 'channels' => ['sms', 'email']]);
    $quote = sentQuote();
    $this->get("/q/{$quote->pay_token}")->assertDontSee('How would you like to get your plants?');
    $this->post("/q/{$quote->pay_token}/delivery", ['fulfilment' => 'collect', 'contact_phone' => '0712345678'])->assertForbidden();

    app(QuotePayments::class)->markPaid($quote, 5000, 'mpesa_manual', 'SKL4H7ABCD');
    $this->get("/q/{$quote->pay_token}")->assertSee('How would you like to get your plants?')->assertSee('Find the place');

    $this->post("/q/{$quote->pay_token}/delivery", ['fulfilment' => 'delivery', 'contact_phone' => '0712345678'])->assertSessionHasErrors('latitude');
    $this->post("/q/{$quote->pay_token}/delivery", ['fulfilment' => 'delivery', 'latitude' => 51.5, 'longitude' => -0.12, 'contact_phone' => '0712345678'])->assertSessionHasErrors('latitude');

    $this->post("/q/{$quote->pay_token}/delivery", [
        'fulfilment' => 'delivery', 'latitude' => -1.3615, 'longitude' => 36.7426, 'place' => 'Langata, Nairobi',
        'address_details' => 'Blue gate', 'contact_phone' => '0712 345 678', 'preferred_date' => now()->addDays(3)->toDateString(), 'notes' => 'Truck access',
    ])->assertRedirect("/q/{$quote->pay_token}");

    $delivery = QuoteDelivery::sole();
    expect($delivery)->fulfilment->toBe('delivery')->contact_phone->toBe('254712345678')->latitude->toBe(-1.3615)
        ->and($delivery->mapUrl())->toContain('-1.3615,36.7426');
    Mail::assertQueued(QuoteDeliveryReceived::class, fn ($m) => $m->hasTo('mary@example.com'));
    Queue::assertPushed(SendAlert::class, fn ($j) => $j->event === 'quote_delivery_details' && str_contains($j->body, 'Langata, Nairobi') && str_contains($j->body, 'google.com/maps'));
    $this->get("/q/{$quote->pay_token}")->assertSee('Delivery details')->assertSee('Change details');

    // Changing to collection clears the pin; once fulfilled it can't change.
    $this->post("/q/{$quote->pay_token}/delivery", ['fulfilment' => 'collect', 'latitude' => -1.3, 'longitude' => 36.7, 'contact_phone' => '0712345678']);
    expect(QuoteDelivery::sole())->fulfilment->toBe('collect')->latitude->toBeNull()->place->toBeNull();
    $quote->update(['status' => QuoteStatus::Fulfilled]);
    $this->post("/q/{$quote->pay_token}/delivery", ['fulfilment' => 'collect', 'contact_phone' => '0712345678'])->assertForbidden();
    $this->get("/q/{$quote->pay_token}")->assertSee('Collection details')->assertDontSee('Change details');
});

it('links the invoice email to the delivery details step', function () {
    $invoice = app(QuotePayments::class)->markPaid(sentQuote(), 5000, 'mpesa_manual', 'SKL4H7ABCD');
    expect((new InvoiceReady($invoice))->render())->toContain('Add delivery details')->toContain($invoice->quote->payUrl());
});
