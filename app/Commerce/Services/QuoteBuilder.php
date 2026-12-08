<?php

namespace App\Commerce\Services;

use App\Commerce\Contracts\Sellable;
use App\Commerce\Models\Quote;
use App\Commerce\Models\QuoteStatus;
use App\Commerce\Tax\TaxClass;
use App\Commerce\Tax\TaxEngine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Creates draft quotes with starting prices, and keeps their totals right. */
class QuoteBuilder
{
    public function __construct(private TaxEngine $tax, private CommerceSettings $settings) {}

    /**
     * @param  array{name: string, phone?: ?string, email?: ?string, organisation?: ?string, location?: ?string}  $customer
     * @param  iterable<array{sellable?: ?Sellable, description?: ?string, quantity: int}>  $items
     */
    public function draft(array $customer, iterable $items, ?Model $source = null, ?int $createdBy = null): Quote
    {
        return DB::transaction(function () use ($customer, $items, $source, $createdBy) {
            $quote = Quote::create([
                'number' => Sequence::next('quote'),
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'status' => QuoteStatus::Draft,
                'customer_name' => $customer['name'],
                'customer_phone' => $customer['phone'] ?? null,
                'customer_email' => $customer['email'] ?? null,
                'customer_organisation' => $customer['organisation'] ?? null,
                'location' => $customer['location'] ?? null,
                'currency' => config('commerce.currency', 'KES'),
                'created_by' => $createdBy,
            ]);

            $sort = 0;
            foreach ($items as $item) {
                $quote->lines()->create($this->lineFor($item['sellable'] ?? null, (int) $item['quantity'], $item['description'] ?? null) + ['sort' => $sort++]);
            }

            return $this->tax->apply($quote);
        });
    }

    /** A line's starting values for a sellable (or a free-text line). */
    public function lineFor(?Sellable $sellable, int $quantity, ?string $description = null): array
    {
        $quantity = max(1, $quantity);
        if (! $sellable) {
            return ['description' => $description ?: 'Item', 'quantity' => $quantity, 'unit_price' => 0, 'tax_class' => $this->tax->defaultClass()];
        }
        $sellable->loadMissing('pricePresets');

        return [
            'sellable_type' => $sellable->getMorphClass(),
            'sellable_id' => $sellable->getKey(),
            'code' => $sellable->sellableCode(),
            'description' => $sellable->sellableName(),
            'unit' => $sellable->sellableUnit(),
            'quantity' => $quantity,
            'unit_price' => method_exists($sellable, 'startingPriceFor') ? (int) $sellable->startingPriceFor($quantity) : (int) $sellable->sellableUnitPrice(),
            'tax_class' => $sellable->sellableTaxClass() ?? $this->tax->defaultClass(),
        ];
    }

    public function recalculate(Quote $quote): Quote
    {
        return $this->tax->apply($quote);
    }

    /** A copy of a quote as a new draft (for an expired or changed one). */
    public function duplicate(Quote $quote, ?int $createdBy = null): Quote
    {
        return DB::transaction(function () use ($quote, $createdBy) {
            $copy = $quote->replicate(['number', 'pay_token', 'status', 'sent_at', 'viewed_at', 'reminded_at', 'paid_at', 'valid_until', 'last_payment_error']);
            $copy->fill(['number' => Sequence::next('quote'), 'status' => QuoteStatus::Draft, 'created_by' => $createdBy])->save();
            foreach ($quote->lines as $line) {
                $copy->lines()->create($line->replicate(['quote_id'])->toArray());
            }

            return $this->tax->apply($copy);
        });
    }

    public function defaultTaxClass(): TaxClass
    {
        return $this->tax->defaultClass();
    }

    public function validDays(): int
    {
        return $this->settings->quoteValidDays();
    }
}
