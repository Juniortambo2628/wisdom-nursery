<?php

namespace App\Commerce\Tax;

/** How a line is taxed. Zero-rated is still a VAT line at 0%; exempt has no VAT line. */
enum TaxClass: string
{
    case Standard = 'standard';
    case Zero = 'zero';
    case Exempt = 'exempt';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standard rate',
            self::Zero => 'Zero-rated',
            self::Exempt => 'Exempt',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
