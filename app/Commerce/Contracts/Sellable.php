<?php

namespace App\Commerce\Contracts;

use App\Commerce\Models\PricePreset;
use App\Commerce\Tax\TaxClass;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Anything a business sells (a plant, a product, a service). The site's own
 * model implements this; OKJT Commerce only ever talks to it through here.
 * Prices are in cents.
 */
interface Sellable
{
    public function sellableName(): string;

    public function sellableCode(): ?string;

    /** e.g. "per seedling", "per tray of 100". */
    public function sellableUnit(): ?string;

    /** The usual unit price, or null when it is always quoted. */
    public function sellableUnitPrice(): ?int;

    /** Null: the business's default tax class. */
    public function sellableTaxClass(): ?TaxClass;

    /** @return MorphMany<PricePreset> */
    public function pricePresets(): MorphMany;
}
