@php
    $lines = $quote->lines->map->snapshot();
@endphp
@include('pdf.commerce._document', [
    'title' => 'QUOTATION',
    'number' => $quote->number,
    'meta' => [
        'Date' => ($quote->sent_at ?? $quote->created_at)->format('j M Y'),
        'Valid until' => $quote->valid_until?->format('j M Y'),
        'Your request' => $quote->source_type && $quote->source_id ? 'Q-'.$quote->source_id : null,
    ],
    'customer' => [$quote->customer_name, $quote->customer_organisation, $quote->customer_phone ? \App\Support\Phone::display($quote->customer_phone) : null, $quote->customer_email, $quote->location ? 'Deliver to: '.$quote->location : null, $quote->customer_kra_pin ? 'KRA PIN '.$quote->customer_kra_pin : null],
    'lines' => $lines,
    'doc' => ['subtotal' => $quote->subtotal, 'tax_total' => $quote->tax_total, 'total' => $quote->total, 'tax_breakdown' => $quote->tax_breakdown],
    'footer' => 'Prices are in Kenya shillings. '.($settings->quoteTerms() ?? 'Plants are reserved once the quote is paid.'),
    'slot' => new \Illuminate\Support\HtmlString(
        ($quote->notes ? '<div class="box"><div class="label">Notes</div>'.nl2br(e($quote->notes)).'</div>' : '')
        .($qr ? '<div class="box"><table style="width:100%"><tr><td style="width:34mm"><img class="qr" src="'.$qr.'" alt=""></td><td style="vertical-align:middle"><div class="label">Pay with M-Pesa</div>Scan the code or <a href="'.e($quote->payUrl()).'" style="color:#123524;font-weight:bold">open your quote page</a> on '.e(parse_url(config('app.url'), PHP_URL_HOST) ?: 'our website').', enter your M-Pesa number and confirm the prompt on your phone. Amount: <strong>'.e(ksh($quote->payableAmount())).'</strong>.</td></tr></table></div>' : '')
    ),
])
