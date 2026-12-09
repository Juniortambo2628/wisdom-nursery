<?php

namespace App\Http\Controllers;

use App\Commerce\Models\Quote;
use App\Commerce\Models\QuoteStatus;
use App\Commerce\Services\Documents;
use App\Commerce\Services\QuotePayments;
use App\Mail\QuoteDeliveryReceived;
use App\Models\QuoteDelivery;
use App\Rules\KenyanPhone;
use App\Services\Alerts\AlertDispatcher;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Okjt\Kit\Payments\Mpesa\MpesaException;
use Okjt\Kit\Payments\Mpesa\MpesaPayment;

/** The customer's side of a quote: view it, pay it by M-Pesa prompt, watch the result, download PDFs. */
class QuotePayController extends Controller
{
    public function show(string $token): View
    {
        $quote = $this->find($token);
        if (! $quote->viewed_at) {
            $quote->forceFill(['viewed_at' => now()])->saveQuietly();
        }
        $payment = $quote->payments()->first();

        return view('pages.quote-pay', [
            'quote' => $quote,
            'payment' => $payment,
            'waiting' => $payment?->status === MpesaPayment::PENDING && $quote->status === QuoteStatus::Sent,
            'phone' => $payment?->phone ? Phone::display($payment->phone) : ($quote->customer_phone ? Phone::display($quote->customer_phone) : ''),
            'delivery' => QuoteDelivery::forQuote($quote),
        ]);
    }

    public function start(Request $request, string $token, QuotePayments $payments): RedirectResponse
    {
        $quote = $this->find($token);
        $data = $request->validate(['phone' => ['required', new KenyanPhone]]);

        try {
            $payments->start($quote, Phone::normalise($data['phone']));
        } catch (MpesaException $e) {
            return back()->withInput()->withErrors(['phone' => $e->getMessage()]);
        }

        return redirect()->route('commerce.pay.show', $token);
    }

    /** Polled while the customer confirms the prompt. */
    public function status(string $token): JsonResponse
    {
        $quote = $this->find($token);
        $payment = $quote->payments()->first();

        return response()->json([
            'status' => $quote->status->value,
            'paid' => in_array($quote->status, [QuoteStatus::Paid, QuoteStatus::Fulfilled], true),
            'payment_status' => $payment?->status,
            'reason' => $quote->last_payment_error,
        ]);
    }

    /** "Paid to the paybill directly? Enter the code": the team checks it and records the payment. */
    public function code(Request $request, string $token, AlertDispatcher $alerts): RedirectResponse
    {
        $quote = $this->find($token);
        $data = $request->validate([
            'mpesa_code' => ['required', 'string', 'regex:/^[A-Za-z0-9]{10}$/'],
        ], ['mpesa_code.regex' => 'An M-Pesa code is 10 letters and numbers, like SKL4H7XXXX.']);
        $code = strtoupper($data['mpesa_code']);

        if ($quote->status === QuoteStatus::Sent && ! str_contains((string) $quote->internal_notes, $code)) {
            $quote->update(['internal_notes' => trim(($quote->internal_notes ? $quote->internal_notes."\n" : '')."Customer says they paid with M-Pesa code {$code} on ".now()->format('j M Y H:i').'. Check it, then use "Record payment".')]);
            $alerts->toTeam('quote_code_submitted', $quote, "QUOTE {$quote->number}: customer sent M-Pesa code {$code} for ".ksh($quote->payableAmount()).'. Check it and record the payment.',
                "M-Pesa code for quote {$quote->number}", config('nursery.whatsapp_alerts.templates.order_paid'), [$quote->number, ksh($quote->payableAmount()), $code, $quote->customer_name]);
        }

        return back()->with('status', 'Thank you. We\'ll check the code and send your invoice once it\'s confirmed.');
    }

    /** After payment: collect at the nursery, or deliver to a pin on the map. Can be changed until fulfilled. */
    public function delivery(Request $request, string $token, AlertDispatcher $alerts): RedirectResponse
    {
        $quote = $this->find($token);
        abort_unless($quote->status === QuoteStatus::Paid, 403);

        $data = $request->validate([
            'fulfilment' => ['required', 'in:collect,delivery'],
            'latitude' => ['nullable', 'required_if:fulfilment,delivery', 'numeric', 'between:-4.9,5.1'],
            'longitude' => ['nullable', 'required_if:fulfilment,delivery', 'numeric', 'between:33.8,42'],
            'place' => ['nullable', 'string', 'max:255'],
            'address_details' => ['nullable', 'string', 'max:500'],
            'contact_phone' => ['required', new KenyanPhone],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'latitude.required_if' => 'Drop a pin on the map where we should deliver.',
            'longitude.required_if' => 'Drop a pin on the map where we should deliver.',
            'latitude.between' => 'Pick a place in Kenya on the map.',
            'longitude.between' => 'Pick a place in Kenya on the map.',
        ]);
        if ($data['fulfilment'] === 'collect') {
            $data = array_merge($data, ['latitude' => null, 'longitude' => null, 'place' => null, 'address_details' => null]);
        }
        $data['contact_phone'] = Phone::normalise($data['contact_phone']);

        $delivery = QuoteDelivery::updateOrCreate(['quote_id' => $quote->id], $data);
        $delivery->setRelation('quote', $quote);

        $alerts->toTeam('quote_delivery_details', $quote,
            "QUOTE {$quote->number} · {$quote->customer_name}\n".$delivery->summary().($delivery->mapUrl() ? "\nMap: ".$delivery->mapUrl() : '').($delivery->notes ? "\nNotes: {$delivery->notes}" : ''),
            ($delivery->isDelivery() ? 'Delivery' : 'Collection')." details for quote {$quote->number}",
            config('nursery.whatsapp_alerts.templates.order_paid'), [$quote->number, money($quote->total), 'Delivery details', $delivery->summary()]);
        if ($quote->customer_email) {
            Mail::to($quote->customer_email, $quote->customer_name)->queue(new QuoteDeliveryReceived($delivery));
        }

        return redirect()->route('commerce.pay.show', $token)->with('status', "Thank you. We have your details and we'll call to confirm the date.");
    }

    public function pdf(string $token, Documents $documents): Response
    {
        $quote = $this->find($token);

        return response($documents->quotePdf($quote), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$quote->number.'.pdf"']);
    }

    public function invoice(string $token, Documents $documents): Response
    {
        $invoice = $this->find($token)->invoice;
        abort_unless($invoice, 404);

        return response($documents->invoicePdf($invoice), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$invoice->number.'.pdf"']);
    }

    private function find(string $token): Quote
    {
        $quote = strlen($token) === 40 ? Quote::query()->with('lines', 'invoice')->where('pay_token', $token)->first() : null;
        abort_if(! $quote || $quote->status === QuoteStatus::Draft, 404);

        return $quote;
    }
}
