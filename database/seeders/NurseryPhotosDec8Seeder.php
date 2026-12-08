<?php

namespace Database\Seeders;

use App\Enums\Availability;
use App\Enums\SoldAs;
use App\Models\Category;
use App\Models\Plant;
use App\Models\PlantImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Photos from the nursery sent by Aldo (8 Dec 2026).
 * - Real photos replace the earlier stand-in photo of three plants, only where that
 *   stand-in is still the plant's photo (photos staff chose are left alone).
 * - Five plants he photographed are added to the catalogue (prices are hidden, so
 *   customers ask for a quote; staff can add prices later in Plants).
 */
class NurseryPhotosDec8Seeder extends Seeder
{
    /** plant slug => [photo, stand-in photo it replaces] */
    private const REPLACE = [
        'grafted-fuerte-avocado' => ['fuerte-avocado', 'site/veg/fuerte-avocado.webp'],
        'cabbage' => ['cabbage-gloria-f1', 'site/farm/veg-seedling-plug.webp'],
        'courgette' => ['courgette', 'site/veg/courgette.webp'],
    ];

    /** slug => [category, name, botanical name, sold as, description] */
    private const NEW = [
        'thika-palm' => ['ornamentals-palms', 'Thika Palm', null, SoldAs::Seedling, 'Thika palm seedlings in grow bags.'],
        'royal-palm' => ['ornamentals-palms', 'Royal Palm', 'Roystonea regia', SoldAs::PerPlant, 'Royal palms in grow bags, for avenues, entrances and landscaping.'],
        'washingtonia-palm' => ['ornamentals-palms', 'Washingtonia Palm', null, SoldAs::PerPlant, 'Fan palms in grow bags, for compounds and landscaping.'],
        'thuja-cypress' => ['ornamentals-palms', 'Thuja Cypress', null, SoldAs::PerPlant, 'Thuja cypress in grow bags, for hedges, borders and entrances.'],
        'peace-lily' => ['indoor-plants', 'Peace Lily', 'Spathiphyllum', SoldAs::PerPlant, 'Indoor plant with glossy leaves and white flowers.'],
    ];

    public function run(): bool
    {
        if (! is_file(database_path('seeders/data/nursery-dec8/courgette.webp'))) {
            return false;
        }

        foreach (self::REPLACE as $slug => [$photo, $old]) {
            $plant = Plant::where('slug', $slug)->first();
            $first = $plant?->images()->first();
            if (! $plant || ($first && $first->path !== $old)) {
                continue;
            }
            $first?->delete();
            PlantImage::create(['plant_id' => $plant->id, 'path' => $this->copy($photo), 'alt' => $plant->name, 'sort_order' => 1]);
        }

        // Aldo's caption names the variety.
        Plant::where('slug', 'cabbage')->where('name', 'Cabbage')->update(['name' => 'Cabbage Gloria F1']);

        $sort = (int) Plant::max('sort_order');
        foreach (self::NEW as $slug => [$category, $name, $botanical, $soldAs, $description]) {
            $categoryId = Category::where('slug', $category)->value('id');
            if (! $categoryId || Plant::where('slug', $slug)->exists()) {
                continue;
            }
            $plant = Plant::create([
                'slug' => $slug,
                'category_id' => $categoryId,
                'name' => $name,
                'botanical_name' => $botanical,
                'sold_as' => $soldAs,
                'price' => 0,
                'stock_qty' => 0,
                'availability' => Availability::OnRequest,
                'description' => $description,
                'is_active' => true,
                'sort_order' => ++$sort,
                'source_ref' => 'aldo-2026-12-08:'.$slug,
            ]);
            PlantImage::create(['plant_id' => $plant->id, 'path' => $this->copy($slug), 'alt' => $name, 'sort_order' => 1]);
        }

        return true;
    }

    private function copy(string $name): string
    {
        foreach (['', '-sm', '-thumb'] as $suffix) {
            $target = "plants/nursery/{$name}{$suffix}.webp";
            if (! Storage::disk('public')->exists($target)) {
                Storage::disk('public')->put($target, file_get_contents(database_path("seeders/data/nursery-dec8/{$name}{$suffix}.webp")));
            }
        }

        return "plants/nursery/{$name}.webp";
    }
}
