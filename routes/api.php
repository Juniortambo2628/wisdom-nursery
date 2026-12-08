<?php

use App\Http\Controllers\MpesaCallbackController;
use Illuminate\Support\Facades\Route;
use Okjt\Kit\Http\Controllers\MpesaController;

// Safaricom posts STK results here. The secret path segment keeps the URL
// unguessable (MPESA_CALLBACK_SECRET); the handler is idempotent.
Route::post('/mpesa/callback/{secret}', MpesaCallbackController::class)
    ->middleware('throttle:120,1')
    ->name('mpesa.callback');

// OKJT Commerce quote payments: the kit's M-Pesa callback (okjt.mpesa.callback_path).
// Each prompt has its own 48-character token; unknown ones are ignored.
Route::post('/commerce/mpesa/callback/{token}', [MpesaController::class, 'callback'])
    ->middleware('throttle:120,1')
    ->name('commerce.mpesa.callback');
