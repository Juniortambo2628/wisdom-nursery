<?php

/*
 * OKJT Commerce: quotes, M-Pesa payment links, invoices and receipts.
 * Built to move into the OKJT Kit (Okjt\Kit\Commerce) once proven here, so
 * nothing in app/Commerce refers to plants or the nursery directly.
 */
return [
    'currency' => 'KES',

    // How long a quote can be paid, and when the reminder goes out.
    'quote_valid_days' => 7,
    'reminder_days_before' => 1,

    // Document numbers: {Y} year, {n} the year's running number.
    'numbers' => [
        'quote' => 'WQ-{Y}-{n}',
        'invoice' => 'WN-INV-{Y}-{n}',
    ],
    'number_padding' => 4,

    /*
     * Tax. Kenya: VAT 16% standard; seedlings and planting seeds are likely
     * zero-rated (to be confirmed by the accountant). VAT is only charged
     * when the business is marked VAT-registered in Site settings. Rates in
     * basis points (1600 = 16%).
     */
    'tax' => [
        'label' => 'VAT',
        'rates' => [
            'standard' => 1600,
            'zero' => 0,
            'exempt' => null,
        ],
        'default_class' => 'zero',
    ],

    // Lines staff can add with one click on a quote.
    'extra_lines' => [
        'delivery' => ['description' => 'Delivery', 'tax_class' => 'standard'],
    ],

    // The site's routes and views OKJT Commerce links to.
    'pay_route' => 'commerce.pay.show',
    'pdf_route' => 'commerce.pay.pdf',
    'views' => [
        'quote_pdf' => 'pdf.commerce.quote',
        'invoice_pdf' => 'pdf.commerce.invoice',
    ],
];
