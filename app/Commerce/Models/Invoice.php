<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Issued once a quote is paid; a fixed copy of the quote's lines and totals. */
class Invoice extends Model
{
    protected $table = 'commerce_invoices';

    protected $guarded = ['id'];

    protected $casts = [
        'subtotal' => 'integer',
        'tax_total' => 'integer',
        'total' => 'integer',
        'amount_paid' => 'integer',
        'tax_breakdown' => 'array',
        'lines' => 'array',
        'etims_response' => 'array',
        'issued_at' => 'datetime',
        'emailed_at' => 'datetime',
    ];

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }
}
