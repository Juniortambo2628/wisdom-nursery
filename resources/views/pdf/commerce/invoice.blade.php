@include('pdf.commerce._document', [
    'title' => 'INVOICE',
    'number' => $invoice->number,
    'meta' => [
        'Date' => $invoice->issued_at->format('j M Y'),
        'Quote' => $invoice->quote?->number,
        'Paid by' => match ($invoice->payment_method) { 'mpesa', 'mpesa_manual' => 'M-Pesa', default => ucfirst($invoice->payment_method) },
        'Receipt' => $invoice->payment_reference,
    ],
    'customer' => [$invoice->customer_name, $invoice->customer_phone ? \App\Support\Phone::display($invoice->customer_phone) : null, $invoice->customer_email, $invoice->customer_kra_pin ? 'KRA PIN '.$invoice->customer_kra_pin : null],
    'lines' => $invoice->lines,
    'doc' => ['subtotal' => $invoice->subtotal, 'tax_total' => $invoice->tax_total, 'total' => $invoice->total, 'tax_breakdown' => $invoice->tax_breakdown, 'paid' => $invoice->amount_paid],
    'footer' => 'Thank you for your order. '.($invoice->etims_control_number ? 'KRA eTIMS control number '.$invoice->etims_control_number.'.' : ''),
    'slot' => new \Illuminate\Support\HtmlString(
        '<div class="box"><strong>PAID</strong> '.e(money($invoice->amount_paid)).($invoice->payment_reference ? ' · M-Pesa '.e($invoice->payment_reference) : '').' · '.e($invoice->issued_at->format('j M Y, H:i')).'</div>'
        .($qr ? '<div class="box"><table style="width:100%"><tr><td style="width:34mm"><img class="qr" src="'.$qr.'" alt=""></td><td style="vertical-align:middle"><div class="label">KRA eTIMS</div>Scan to check this invoice with KRA.</td></tr></table></div>' : '')
    ),
])
