<?php

namespace App\Commerce\Tax;

use App\Commerce\Models\Quote;
use App\Commerce\Services\CommerceSettings;

/**
 * Works out every line, the subtotal, each tax and the total. VAT is added
 * only when the quote's "Include taxes" is on and the business is
 * VAT-registered; rates are saved on each line. Rounded per line, to the cent.
 */
class TaxEngine
{
    public function __construct(private CommerceSettings $settings) {}

    public function canCharge(): bool
    {
        return $this->settings->vatRegistered();
    }

    public function rateFor(TaxClass $class): ?int
    {
        $rates = (array) config('commerce.tax.rates', []);

        return array_key_exists($class->value, $rates) && $rates[$class->value] !== null ? (int) $rates[$class->value] : null;
    }

    public function defaultClass(): TaxClass
    {
        return TaxClass::tryFrom((string) ($this->settings->value('default_tax_class') ?: config('commerce.tax.default_class', 'zero'))) ?? TaxClass::Zero;
    }

    /**
     * Totals for plain line data (the quote builder's live preview).
     *
     * @param  iterable<array{quantity: int|string|null, unit_price: int|null, tax_class: string|TaxClass|null}>  $lines  unit_price in cents
     * @return array{lines: list<array{subtotal: int, tax: int, total: int, rate: ?int}>, subtotal: int, tax_total: int, total: int, breakdown: list<array{label: string, rate: ?int, taxable: int, tax: int}>}
     */
    public function totals(iterable $lines, bool $includeTax): array
    {
        $apply = $includeTax && $this->canCharge();
        $label = (string) config('commerce.tax.label', 'VAT');
        $out = [];
        $breakdown = [];
        $subtotal = $taxTotal = 0;

        foreach ($lines as $line) {
            $qty = max(0, (int) ($line['quantity'] ?? 0));
            $price = max(0, (int) ($line['unit_price'] ?? 0));
            $class = $line['tax_class'] instanceof TaxClass ? $line['tax_class'] : (TaxClass::tryFrom((string) ($line['tax_class'] ?? '')) ?? $this->defaultClass());
            $lineSubtotal = $qty * $price;
            $rate = $apply ? $this->rateFor($class) : null;
            $tax = $rate ? (int) round($lineSubtotal * $rate / 10000) : 0;

            if ($apply) {
                $key = $rate === null ? 'exempt' : (string) $rate;
                $breakdown[$key] ??= ['label' => $rate === null ? "{$label} exempt" : $label.' '.rtrim(rtrim(number_format($rate / 100, 2), '0'), '.').'%', 'rate' => $rate, 'taxable' => 0, 'tax' => 0];
                $breakdown[$key]['taxable'] += $lineSubtotal;
                $breakdown[$key]['tax'] += $tax;
            }

            $out[] = ['subtotal' => $lineSubtotal, 'tax' => $tax, 'total' => $lineSubtotal + $tax, 'rate' => $rate, 'class' => $class];
            $subtotal += $lineSubtotal;
            $taxTotal += $tax;
        }

        return ['lines' => $out, 'subtotal' => $subtotal, 'tax_total' => $taxTotal, 'total' => $subtotal + $taxTotal, 'breakdown' => array_values($breakdown)];
    }

    /** Apply to a saved quote and its lines. */
    public function apply(Quote $quote): Quote
    {
        $lines = $quote->lines()->get();
        $result = $this->totals($lines->map(fn ($l) => ['quantity' => $l->quantity, 'unit_price' => $l->unit_price, 'tax_class' => $l->tax_class]), (bool) $quote->include_tax);

        foreach ($lines->values() as $i => $line) {
            $r = $result['lines'][$i];
            $line->update(['tax_class' => $r['class'], 'tax_rate' => $r['rate'], 'line_subtotal' => $r['subtotal'], 'line_tax' => $r['tax'], 'line_total' => $r['total']]);
        }
        $quote->update([
            'include_tax' => $quote->include_tax && $this->canCharge(),
            'subtotal' => $result['subtotal'],
            'tax_total' => $result['tax_total'],
            'total' => $result['total'],
            'tax_breakdown' => $result['breakdown'] ?: null,
        ]);

        return $quote->setRelation('lines', $lines);
    }
}
