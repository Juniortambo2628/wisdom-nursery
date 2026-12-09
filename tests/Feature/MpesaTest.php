<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderPaid;
use App\Jobs\SendAlert;
use App\Models\Order;
use App\Models\Plant;
use Database\Seeders\DemoPlantSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Okjt\Kit\Payments\Mpesa\FakeMpesaGateway;
use Okjt\Kit\Payments\Mpesa\MpesaGateway;
use Okjt\Kit\Payments\Mpesa\MpesaPayment;
use Okjt\Kit\Switches\Switches;

/*
 * Shop checkout through the OKJT kit's M-Pesa module: the kit sends the
 * prompt, checks Safaricom's callback and reconciles lost ones; the shop's
 * PaymentService applies the outcome to the order.
 */
beforeEach(function () {
    $this->seed();
    $this->seed(DemoPlantSeeder::class);
    config(['okjt.mpesa.consumer_key' => 'key', 'okjt.mpesa.consumer_secret' => 'secret', 'okjt.mpesa.shortcode' => '174379',
        'okjt.mpesa.passkey' => 'pass', 'okjt.mpesa.type' => 'paybill', 'nursery.mpesa.callback_secret' => 'test-secret']);
    $this->app->instance(MpesaGateway::class, $this->mpesa = new FakeMpesaGateway);
    $this->swiss = Plant::where('slug', 'swiss-cheese-plant')->first(); // stock 25
});

/** Safaricom's callback for the last prompt, posted to the address the kit gave it. */
function mpesaCallback($test, int $code = 0, ?int $amount = null, string $receipt = 'SKL4H7ABCD')
{
    $path = parse_url(end($test->mpesa->pushes)['callback_url'], PHP_URL_PATH);

    return $test->postJson($path, $test->mpesa->callbackBody($code, $amount, $receipt));
}

function placeOrder($test, int $qty = 2): Order
{
    $test->post('/cart', ['plant_id' => $test->swiss->id, 'qty' => $qty]);
    $test->post('/checkout', ['name' => 'Jane Wanjiru', 'phone' => '0712345678', 'fulfilment' => 'collect', 'mpesa_phone' => '0712345678', '_ts' => time() - 10]);

    return Order::latest('id')->first();
}

it('sends an STK push at checkout through the kit', function () {
    $order = placeOrder($this);

    $push = $this->mpesa->pushes[0];
    expect($push)->amount->toBe(3200)->phone->toBe('254712345678')->reference->toBe(preg_replace('/[^A-Z0-9]/', '', $order->number))
        ->and($push['to']->receiver())->toBe('174379')->and($push['to']->isTill())->toBeFalse()
        ->and($push['callback_url'])->toContain('/api/commerce/mpesa/callback/');
    expect($order->latestPayment)->checkout_request_id->toBe('ws_CO_fake_1')->status->toBe(PaymentStatus::Pending)
        ->and(MpesaPayment::sole()->payable->is($order->latestPayment))->toBeTrue();
    $this->get(route('orders.show', $order))->assertSee('Check your phone');
});

it('uses Buy Goods for a till', function () {
    config(['okjt.mpesa.type' => 'till', 'okjt.mpesa.till_number' => '5678901']);
    placeOrder($this);
    expect($this->mpesa->pushes[0]['to'])->isTill()->toBeTrue()->receiver()->toBe('5678901');
});

it('marks the order paid on a successful callback, reduces stock and alerts the team', function () {
    Queue::fake();
    $order = placeOrder($this, 2);

    mpesaCallback($this)->assertOk()->assertJson(['ResultCode' => 0]);

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($order->paid_at)->not->toBeNull()
        ->and($order->latestPayment->mpesa_receipt)->toBe('SKL4H7ABCD')
        ->and($order->latestPayment->raw_callback)->toHaveKey('mpesa_receipt')
        ->and($this->swiss->fresh()->stock_qty)->toBe(23);
    Queue::assertPushed(SendAlert::class, fn ($j) => $j->event === 'customer_paid' && $j->recipient === '254712345678');
    $this->getJson(route('orders.status', $order))->assertJson(['paid' => true, 'receipt' => 'SKL4H7ABCD']);
});

it('processes the same callback only once', function () {
    Event::fake([OrderPaid::class]);
    placeOrder($this, 2);

    mpesaCallback($this);
    mpesaCallback($this)->assertOk();

    Event::assertDispatchedTimes(OrderPaid::class, 1);
    expect($this->swiss->fresh()->stock_qty)->toBe(23);
});

it('records a failed or cancelled payment and lets the customer retry', function () {
    $order = placeOrder($this);

    mpesaCallback($this, 1032)->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and($order->latestPayment->status)->toBe(PaymentStatus::Cancelled);
    $this->get(route('orders.show', $order))->assertSee('The payment didn')->assertSee('Send prompt again');

    $this->post(route('orders.retry', $order), ['phone' => '0712345678'])->assertRedirect();
    expect($order->payments()->count())->toBe(2)
        ->and($order->latestPayment()->first()->checkout_request_id)->toBe('ws_CO_fake_2');
});

it('holds a payment for checking when the amount does not match', function () {
    Event::fake([OrderPaid::class]);
    $order = placeOrder($this);

    mpesaCallback($this, 0, 100);

    expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and($order->latestPayment->status)->toBe(PaymentStatus::PendingVerification);
    Event::assertNotDispatched(OrderPaid::class);
});

it('ignores callbacks that are not for one of our prompts', function () {
    $order = placeOrder($this);
    $this->postJson('/api/commerce/mpesa/callback/'.str_repeat('x', 48), $this->mpesa->callbackBody())->assertOk();
    $this->postJson('/api/mpesa/callback/wrong', $this->mpesa->callbackBody())->assertNotFound();
    expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment);
});

it('reconciles a payment whose callback never came', function () {
    $order = placeOrder($this);
    $this->mpesa->answers['ws_CO_fake_1'] = ['pending' => false, 'result_code' => '0', 'result_desc' => 'The service request is processed successfully.'];
    MpesaPayment::query()->update(['created_at' => now()->subMinutes(3)]);

    $this->artisan('okjt:mpesa-reconcile')->assertSuccessful();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
    // a late callback still adds the receipt, without paying twice
    mpesaCallback($this);
    expect(MpesaPayment::sole()->mpesa_receipt)->toBe('SKL4H7ABCD')
        ->and($order->latestPayment->fresh()->mpesa_receipt)->toBe('SKL4H7ABCD');
});

it('keeps the order open when Safaricom refuses the push', function () {
    $this->mpesa->refuse = "M-Pesa couldn't send the prompt.";
    $order = placeOrder($this);

    expect($order->latestPayment->status)->toBe(PaymentStatus::Failed)
        ->and($order->status)->toBe(OrderStatus::PendingPayment);
    $this->get(route('orders.show', $order))->assertSee('Send prompt again');
});

it('falls back to the till and code when M-Pesa is switched off', function () {
    Switches::set('mpesa', false);
    $order = placeOrder($this);

    expect($this->mpesa->pushes)->toBeEmpty()->and($order->payments()->count())->toBe(0);
    $this->get(route('orders.show', $order))->assertDontSee('Send prompt again');
});
