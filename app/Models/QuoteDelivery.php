<?php

namespace App\Models;

use App\Commerce\Models\Quote;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The customer's collection or delivery details for a paid quote, given on the quote's page after payment. */
class QuoteDelivery extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'preferred_date' => 'date',
    ];

    public static function forQuote(Quote $quote): ?self
    {
        return static::query()->where('quote_id', $quote->id)->first();
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function isDelivery(): bool
    {
        return $this->fulfilment === 'delivery';
    }

    /** Opens the pin in Google Maps on staff phones. */
    public function mapUrl(): ?string
    {
        return $this->latitude !== null && $this->longitude !== null
            ? 'https://www.google.com/maps/search/?api=1&query='.$this->latitude.','.$this->longitude
            : null;
    }

    /** One line for alerts and the dashboard. */
    public function summary(): string
    {
        $when = $this->preferred_date ? ' from '.$this->preferred_date->format('j M Y') : '';
        $how = $this->isDelivery()
            ? 'Deliver to '.trim(($this->place ?: 'the pin').($this->address_details ? " ({$this->address_details})" : '')).$when
            : 'Collect at the nursery'.$when;

        return $how.'. Contact '.Phone::display($this->contact_phone).'.';
    }
}
