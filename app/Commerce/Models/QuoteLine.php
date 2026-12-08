<?php

namespace App\Commerce\Models;

use App\Commerce\Tax\TaxClass;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class QuoteLine extends Model
{
    protected $table = 'commerce_quote_lines';

    protected $guarded = ['id'];

    protected $casts = [
        'tax_class' => TaxClass::class,
        'quantity' => 'integer',
        'unit_price' => 'integer',
        'tax_rate' => 'integer',
        'line_subtotal' => 'integer',
        'line_tax' => 'integer',
        'line_total' => 'integer',
    ];

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function sellable(): MorphTo
    {
        return $this->morphTo();
    }

    /** As saved on an invoice. */
    public function snapshot(): array
    {
        return [
            'code' => $this->code,
            'description' => $this->description,
            'unit' => $this->unit,
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'tax_class' => $this->tax_class?->value,
            'tax_rate' => $this->tax_rate,
            'line_subtotal' => $this->line_subtotal,
            'line_tax' => $this->line_tax,
            'line_total' => $this->line_total,
        ];
    }
}
