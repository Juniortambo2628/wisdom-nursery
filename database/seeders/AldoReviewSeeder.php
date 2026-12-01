<?php

namespace Database\Seeders;

use App\Enums\Availability;
use App\Models\Plant;
use App\Models\PlantImage;
use Illuminate\Database\Seeder;

/**
 * Aldo's review (1 Dec 2026):
 *  - "Our plants" repeated one photo on all four grafted fruit trees: keep the
 *    placeholder on Grafted Hass Avocado only, the others show "Photo soon".
 *  - Italian and Lemon Cypress were hidden (no price yet): show them in Ornamentals
 *    as "Available to order" with "Ask for price", and in Popular this season.
 * Only touches what is still as this project left it.
 */
class AldoReviewSeeder extends Seeder
{
    public function run(): void
    {
        PlantImage::where('path', 'site/brand/category-fruit-trees.webp')
            ->whereHas('plant', fn ($q) => $q->where('slug', 'like', 'grafted-%')->where('slug', '!=', 'grafted-hass-avocado'))
            ->delete();

        Plant::whereIn('slug', ['italian-cypress', 'lemon-cypress'])
            ->where('is_active', false)->where('price', 0)
            ->update(['is_active' => true, 'availability' => Availability::OnRequest->value, 'is_featured' => true]);
    }
}
