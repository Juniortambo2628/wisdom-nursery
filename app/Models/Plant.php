<?php

namespace App\Models;

use App\Commerce\Contracts\HasPricePresets;
use App\Commerce\Contracts\Sellable;
use App\Commerce\Tax\TaxClass;
use App\Enums\Availability;
use App\Enums\SoldAs;
use App\Jobs\NotifyBackInStock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Plant extends Model implements Sellable
{
    use HasFactory, HasPricePresets;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'availability' => Availability::class,
            'sold_as' => SoldAs::class,
            'ready_on' => 'date',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'price' => 'integer',
            'stock_qty' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // "Notify me": text waiting customers when a plant becomes buyable again.
        static::updated(function (Plant $plant) {
            if (! $plant->wasChanged(['stock_qty', 'availability', 'is_active'])) {
                return;
            }
            $before = (clone $plant)->setRawAttributes($plant->getRawOriginal());
            if (! $before->isBuyable() && $plant->isBuyable() && $plant->stockAlerts()->whereNull('notified_at')->exists()) {
                NotifyBackInStock::dispatch($plant);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PlantImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(PlantImage::class)->orderBy('sort_order');
    }

    public function pairings(): BelongsToMany
    {
        return $this->belongsToMany(Plant::class, 'plant_pairings', 'plant_id', 'paired_plant_id');
    }

    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Can be added to the cart and paid for. Plants that are coming soon can
     * be pre-ordered while they have stock (as the concepts deck shows); the
     * cart shows their ready date.
     */
    public function isBuyable(): bool
    {
        return $this->is_active
            && ! in_array($this->availability, [Availability::OutOfStock, Availability::OnRequest], true)
            && $this->stock_qty > 0
            && prices_shown();
    }

    /** "KSh 1,600", or "Ask for price" while no price is set (0). */
    public function priceLabel(): string
    {
        if (! prices_shown()) {
            return '';
        }

        return $this->price > 0 ? ksh($this->price) : 'Ask for price';
    }

    /** Shown as "Available to order": customers ask for a quote instead of paying online. */
    public function isOnRequest(): bool
    {
        return $this->is_active && ($this->availability === Availability::OnRequest
            || (! prices_shown() && $this->availability !== Availability::OutOfStock));
    }

    public function isComingSoon(): bool
    {
        return $this->availability === Availability::ReadyOn && $this->ready_on?->isFuture();
    }

    /** "ready" | "soon" | "request" | "out", for the coloured availability dot. */
    public function availabilityTone(): string
    {
        if ($this->isOnRequest()) {
            return 'request';
        }
        if (! $this->isBuyable()) {
            return 'out';
        }

        return $this->isComingSoon() ? 'soon' : 'ready';
    }

    /** "Ready now" / "Ready in 3 weeks" / "Out of stock". */
    public function availabilityLabel(): string
    {
        if ($this->availability === Availability::Ready && $this->stock_qty <= 0) {
            return prices_shown() ? Availability::OutOfStock->label() : Availability::OnRequest->label();
        }

        if ($this->availability === Availability::ReadyOn && $this->ready_on) {
            $weeks = (int) max(1, ceil(now()->startOfDay()->diffInDays($this->ready_on, false) / 7));

            return $weeks === 1 ? 'Ready in 1 week' : "Ready in {$weeks} weeks";
        }

        return $this->availability->label();
    }

    // OKJT Commerce (Sellable): prices in cents.

    public function sellableName(): string
    {
        return $this->name;
    }

    public function sellableCode(): ?string
    {
        return $this->code;
    }

    public function sellableUnit(): ?string
    {
        return match ($this->sold_as) {
            SoldAs::Seedling => 'per seedling',
            SoldAs::Tray => $this->set_size ? 'per tray of '.number_format($this->set_size) : 'per tray',
            SoldAs::Grafted => 'per grafted plant',
            default => 'per plant',
        };
    }

    public function sellableUnitPrice(): ?int
    {
        return $this->price > 0 ? $this->price * 100 : null;
    }

    public function sellableTaxClass(): ?TaxClass
    {
        return null; // the nursery's default (Site settings), until the accountant sets classes per plant
    }
}
