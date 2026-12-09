<?php

use Okjt\Kit\Payments\Mpesa\DarajaGateway;
use Okjt\Kit\Payments\Mpesa\SettingsPayeeShortcodes;

/*
 * The OKJT Laravel Kit (okjt/laravel-kit), as Wisdom uses it. Only the keys
 * set here change; everything else keeps the kit's defaults.
 *
 * M-Pesa: the kit's STK push, callback checks and reconcile job take quote
 * payments. Keys saved on the dashboard's M-Pesa setup page win; any left
 * blank fall back to the MPESA_* values in .env (the same ones the shop
 * checkout uses).
 */
return [
    'mpesa' => [
        'switch' => 'mpesa',
        'env' => env('MPESA_ENV', 'sandbox'),
        'consumer_key' => env('MPESA_CONSUMER_KEY'),
        'consumer_secret' => env('MPESA_CONSUMER_SECRET'),
        'shortcode' => env('MPESA_SHORTCODE'),
        'type' => env('MPESA_TYPE', 'paybill'),
        'till_number' => env('MPESA_TYPE') === 'till' ? env('MPESA_PARTY_B') : null,
        'passkey' => env('MPESA_PASSKEY'),
        'callback_base' => env('OKJT_MPESA_CALLBACK_BASE'),
        'callback_path' => 'api/commerce/mpesa/callback',
        'reference' => env('MPESA_ACCOUNT_REFERENCE', 'WisdomNursery'),
        'description' => 'Plants',
        'min_amount' => 1,
        'max_amount' => 250000,
        'pending_timeout' => 300,
        'http_timeout' => 20,
        'per_workspace' => false,
        'reconcile' => true,
        'gateway' => DarajaGateway::class,
        'payees' => SettingsPayeeShortcodes::class,
    ],

    'switches' => [
        'mpesa' => [
            'label' => 'Take payments by M-Pesa',
            'description' => 'Customers get an M-Pesa prompt at checkout and on a quote\'s pay link.',
            'default' => env('OKJT_SWITCH_MPESA', true),
        ],
    ],
];
