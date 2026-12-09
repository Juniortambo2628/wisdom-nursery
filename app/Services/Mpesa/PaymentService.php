<?php

namespace App\Services\Mpesa;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderPaid;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Okjt\Kit\Payments\Mpesa\Mpesa;
use Okjt\Kit\Payments\Mpesa\MpesaException;
use Okjt\Kit\Payments\Mpesa\MpesaPayment;
use Okjt\Kit\Payments\Mpesa\MpesaSettings;

/**
 * Everything that changes a payment's state goes through here, so the STK
 * outcome, a status query and a manual code confirmed in the dashboard all
 * behave the same way, and each payment is processed exactly once.
 *
 * The prompt itself, M-Pesa's callback, its checks and the reconcile job
 * are the OKJT kit's (Okjt\Kit\Payments\Mpesa, shared with quote payments);
 * the kit's MpesaPaymentSettled event brings the outcome back here.
 */
class PaymentService
{
    public function __construct(private Mpesa $mpesa, private MpesaSettings $settings) {}

    /** M-Pesa prompts can be sent: switched on, with keys and a paybill or till. */
    public function isConfigured(): bool
    {
        return $this->settings->isOn() && $this->settings->isConfigured();
    }

    /** Creates a payment and sends the STK prompt. Never throws: failures are stored on the payment. */
    public function requestStk(Order $order, string $phone): ?Payment
    {
        if (! $this->isConfigured()) {
            return null; // site runs with WhatsApp / till fallback until Daraja is approved
        }

        $payment = $order->payments()->create([
            'method' => 'stk',
            'phone' => $phone,
            'amount' => $order->total,
            'status' => PaymentStatus::Pending,
        ]);

        try {
            $prompt = $this->mpesa->start($phone, $order->total, $order->number, 'Plants '.$order->number, $payment, ['order' => $order->number]);
            $payment->update([
                'checkout_request_id' => $prompt->checkout_request_id,
                'merchant_request_id' => $prompt->merchant_request_id,
            ]);
        } catch (MpesaException $e) {
            Log::warning('STK push failed', ['order' => $order->number, 'error' => $e->getMessage()]);
            $payment->refresh()->update([
                'status' => PaymentStatus::Failed,
                'result_desc' => mb_substr($e->getMessage(), 0, 250),
                'processed_at' => now(),
            ]);
        }

        return $payment;
    }

    /** Handles the JSON Safaricom posts to the callback URL. */
    public function handleCallback(array $payload): void
    {
        $cb = data_get($payload, 'Body.stkCallback');
        $checkoutId = $cb['CheckoutRequestID'] ?? null;
        if (! $checkoutId) {
            Log::warning('M-Pesa callback without CheckoutRequestID', ['payload' => $payload]);

            return;
        }

        $payment = Payment::where('checkout_request_id', $checkoutId)->first();
        if (! $payment) {
            Log::warning('M-Pesa callback for unknown CheckoutRequestID', ['id' => $checkoutId]);

            return;
        }

        $items = collect(data_get($cb, 'CallbackMetadata.Item', []))->pluck('Value', 'Name');
        $resultCode = (int) ($cb['ResultCode'] ?? -1);

        if ($resultCode === 0) {
            $this->markPaid($payment, $items->get('MpesaReceiptNumber'), (int) $items->get('Amount'), $payload, 0, $cb['ResultDesc'] ?? null);
        } else {
            $this->markFailed($payment, $resultCode, $cb['ResultDesc'] ?? 'Payment not completed', $payload);
        }
    }

    /**
     * Marks a payment successful: order paid, stock reduced, OrderPaid fired.
     * Idempotent: a payment already processed is never processed again (a
     * later callback may still add the receipt the status query lacked).
     */
    public function markPaid(Payment $payment, ?string $receipt, ?int $amount, ?array $raw = null, ?int $resultCode = 0, ?string $resultDesc = null): void
    {
        $paidOrder = DB::transaction(function () use ($payment, $receipt, $amount, $raw, $resultCode, $resultDesc) {
            /** @var Payment $payment */
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->first();

            if ($payment->processed_at && $payment->status === PaymentStatus::Success) {
                if ($receipt && ! $payment->mpesa_receipt) {
                    $payment->update(['mpesa_receipt' => $receipt, 'raw_callback' => $raw ?? $payment->raw_callback]);
                }

                return null;
            }

            $amount ??= $payment->amount;
            $fields = [
                'mpesa_receipt' => $receipt ?? $payment->mpesa_receipt,
                'result_code' => $resultCode,
                'result_desc' => $resultDesc,
                'raw_callback' => $raw ?? $payment->raw_callback,
                'processed_at' => now(),
            ];

            if ($amount < $order->total) {
                // Paid less than the order total: the team checks it in the dashboard.
                $payment->update($fields + [
                    'status' => PaymentStatus::PendingVerification,
                    'result_desc' => "Amount mismatch: paid KSh {$amount}, order total KSh {$order->total}",
                ]);
                Log::warning('M-Pesa amount mismatch', ['order' => $order->number, 'paid' => $amount, 'total' => $order->total]);

                return null;
            }

            $payment->update($fields + ['status' => PaymentStatus::Success]);

            if ($order->isPaid() || $order->status === OrderStatus::Cancelled) {
                Log::warning('Payment for an order already paid or cancelled', ['order' => $order->number, 'payment' => $payment->id]);

                return null;
            }

            $order->transitionTo(OrderStatus::Paid);

            foreach ($order->items as $item) {
                if ($item->plant_id) {
                    Plant::whereKey($item->plant_id)->update([
                        'stock_qty' => DB::raw('CASE WHEN stock_qty > '.(int) $item->stockUnits().' THEN stock_qty - '.(int) $item->stockUnits().' ELSE 0 END'),
                    ]);
                }
            }

            return $order;
        });

        if ($paidOrder) {
            OrderPaid::dispatch($paidOrder->fresh(['items', 'latestPayment']));
        }
    }

    public function markFailed(Payment $payment, int $resultCode, string $desc, ?array $raw = null): void
    {
        DB::transaction(function () use ($payment, $resultCode, $desc, $raw) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if ($payment->processed_at) {
                return;
            }
            $payment->update([
                'status' => $resultCode === 1032 ? PaymentStatus::Cancelled : PaymentStatus::Failed,
                'result_code' => $resultCode,
                'result_desc' => mb_substr($desc, 0, 250),
                'raw_callback' => $raw,
                'processed_at' => now(),
            ]);
        });
    }

    /** The kit's outcome for a prompt sent at checkout. */
    public function settled(MpesaPayment $prompt): void
    {
        $payment = $prompt->payable;
        if (! $payment instanceof Payment) {
            return;
        }
        $raw = $prompt->present();

        if ($prompt->isPaid()) {
            $this->markPaid($payment, $prompt->mpesa_receipt, $prompt->amount, $raw, 0, $prompt->result_desc);
        } elseif ($prompt->result_desc === 'Amount mismatch') {
            // A "paid" answer for another amount: the team checks it in the dashboard.
            DB::transaction(function () use ($payment, $raw) {
                $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
                if (! $payment->processed_at) {
                    $payment->update(['status' => PaymentStatus::PendingVerification, 'result_desc' => 'Amount mismatch: check the M-Pesa statement', 'raw_callback' => $raw, 'processed_at' => now()]);
                }
            });
            Log::warning('M-Pesa amount mismatch', ['payment' => $payment->id]);
        } elseif ($prompt->status !== MpesaPayment::PENDING) {
            $code = match ($prompt->status) {
                MpesaPayment::CANCELLED => 1032,
                MpesaPayment::TIMED_OUT => 1037,
                default => (int) ($prompt->result_code ?? -1),
            };
            $this->markFailed($payment, $code, $prompt->result_desc ?: 'Payment not completed', $raw);
        }
    }
}
