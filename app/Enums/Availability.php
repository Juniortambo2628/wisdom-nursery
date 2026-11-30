<?php

namespace App\Enums;

enum Availability: string
{
    case Ready = 'ready';
    case ReadyOn = 'ready_on';
    case OutOfStock = 'out_of_stock';
    case OnRequest = 'on_request'; // in production; customers ask for a quote (no stock count yet)

    public function label(): string
    {
        return match ($this) {
            self::Ready => 'Ready now',
            self::ReadyOn => 'Coming soon',
            self::OutOfStock => 'Out of stock',
            self::OnRequest => 'Available to order',
        };
    }
}
