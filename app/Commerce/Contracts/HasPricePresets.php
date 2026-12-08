<?php

namespace App\Commerce\Contracts;

use App\Commerce\Models\PricePreset;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** For a Sellable model: its price presets (fixed prices or ranges, by quantity). */
trait HasPricePresets
{
    public function pricePresets(): MorphMany
    {
        return $this->morphMany(PricePreset::class, 'sellable')->orderBy('sort')->orderBy('min_qty');
    }

    /** The starting price for a quantity: the preset for the largest quantity reached, else the usual price. */
    public function startingPriceFor(int $quantity): ?int
    {
        $preset = $this->pricePresets
            ->filter(fn (PricePreset $p) => ($p->min_qty ?? 0) <= $quantity)
            ->sortByDesc(fn (PricePreset $p) => $p->min_qty ?? 0)
            ->first();

        return $preset?->min_price ?? $this->sellableUnitPrice();
    }
}
