<?php

namespace Database\Seeders;

use App\Enums\Availability;
use App\Enums\SoldAs;
use App\Models\Category;
use App\Models\GalleryImage;
use App\Models\Plant;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Aldo's review (2 Dec 2026):
 *  - Services: "Crop information" becomes "Tree grafting";
 *  - the large photo at the bottom of the home page (first gallery photo) becomes a
 *    wide, full view of fruit seedlings under the shade net instead of a narrow bed;
 *  - Grafted Purple Passion added (from the call), price to come.
 * Text is changed only while it is still what this project wrote.
 */
class AldoRound3Seeder extends Seeder
{
    public function run(): void
    {
        if (in_array(setting('service_4_title'), ['Crop information', null, ''], true)) {
            Setting::put('service_4_title', 'Tree grafting');
            Setting::put('service_4_text', 'Fruit trees grafted at the nursery from selected mother trees, so they stay true to type and fruit earlier: avocados, mangoes, oranges and other citrus.');
        }

        $lead = GalleryImage::where('path', 'site/farm/fruit-seedlings-shade-net.webp')->first();
        $first = GalleryImage::orderBy('sort_order')->first();
        if ($lead && $first && $first->path === 'site/farm/seedling-beds-1.webp') {
            [$a, $b] = [$first->sort_order, $lead->sort_order];
            $first->update(['sort_order' => $b]);
            $lead->update(['sort_order' => $a]);
        }

        $fruit = Category::where('slug', 'fruit-trees')->value('id');
        if ($fruit && ! Plant::where('slug', 'grafted-purple-passion')->exists()) {
            Plant::create([
                'category_id' => $fruit, 'name' => 'Grafted Purple Passion', 'slug' => 'grafted-purple-passion',
                'botanical_name' => 'Passiflora edulis', 'sold_as' => SoldAs::Grafted, 'price' => 0, 'stock_qty' => 0,
                'availability' => Availability::OnRequest, 'is_active' => true,
                'description' => 'Grafted purple passion fruit seedling.',
                'sort_order' => (int) Plant::max('sort_order') + 1, 'source_ref' => 'call-2026-12-01:grafted-purple-passion',
            ]);
        }
    }
}
