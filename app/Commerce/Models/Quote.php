<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;
use Okjt\Kit\Payments\Mpesa\MpesaPayment;

/**
 * A priced quote: lines, taxes, a validity date and a pay link. Amounts are
 * in cents; M-Pesa takes whole shillings (payableAmount()).
 */
class Quote extends Model
{
    protected $table = 'commerce_quotes';

    protected $guarded = ['id'];

    protected $casts = [
        'status' => QuoteStatus::class,
        'include_tax' => 'boolean',
        'subtotal' => 'integer',
        'tax_total' => 'integer',
        'total' => 'integer',
        'tax_breakdown' => 'array',
        'valid_until' => 'date',
        'sent_at' => 'datetime',
        'viewed_at' => 'datetime',
        'reminded_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    protected $attributes = ['status' => 'draft', 'currency' => 'KES'];

    protected static function booted(): void
    {
        static::creating(function (Quote $quote) {
            $quote->pay_token ??= Str::random(40);
        });
    }

    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class)->orderBy('sort')->orderBy('id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(MpesaPayment::class, 'payable')->latest('id');
    }

    /** M-Pesa takes whole shillings: the total, rounded to the nearest shilling. */
    public function payableAmount(): int
    {
        return (int) round($this->total / 100);
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->endOfDay()->isPast();
    }

    /** Sent, not yet paid, and still valid. */
    public function isPayable(): bool
    {
        return $this->status === QuoteStatus::Sent && ! $this->isExpired() && $this->payableAmount() > 0;
    }

    public function payUrl(): string
    {
        return route(config('commerce.pay_route', 'commerce.pay.show'), $this->pay_token);
    }

    public function pdfUrl(): string
    {
        return route(config('commerce.pdf_route', 'commerce.pay.pdf'), $this->pay_token);
    }

    public function reference(): string
    {
        return $this->number ?? 'Draft #'.$this->id;
    }

    /** A pending prompt for this quote, if one is out. */
    public function pendingPayment(): ?MpesaPayment
    {
        return $this->payments()->where('status', MpesaPayment::PENDING)->first();
    }
}
