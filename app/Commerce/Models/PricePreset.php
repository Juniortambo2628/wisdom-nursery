<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** A ready price for a sellable: fixed (min only) or a range (min to max), optionally from a quantity. */
class PricePreset extends Model
{
    protected $table = 'commerce_price_presets';

    protected $guarded = ['id'];

    protected $casts = ['min_price' => 'integer', 'max_price' => 'integer', 'min_qty' => 'integer'];

    public function sellable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isRange(): bool
    {
        return $this->max_price !== null && $this->max_price > $this->min_price;
    }

    /** "Seedling, 1,000 or more: KES 45 to 60 per seedling" */
    public function summary(): string
    {
        $price = money($this->min_price).($this->isRange() ? ' to '.money($this->max_price, false) : '');

        return trim($this->label.': '.$price.($this->unit ? ' '.$this->unit : ''));
    }
}
