<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\GalleryImage;
use App\Models\Plant;
use App\Models\PlantImage;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * The farm's own photos from Aldo (1 Dec 2026): fuller beds to show capacity, the dam
 * for irrigation, fruiting trees and the vegetable seedlings. Not used: a lemon close-up
 * that looks like a stock photo, and a passion-fruit poster carrying another business's
 * name and phone number.
 */
class FarmPhotosSeeder extends Seeder
{
    /** Home "Our story" and the facilities block: the dam and full beds. */
    private const SETTINGS = [
        'image_story_main' => 'dam-2',
        'image_story_small' => 'seedling-beds-2',
        'image_facility_1' => 'fruit-seedlings-shade-net',
        'image_facility_2' => 'greenhouse-beds-1',
        'image_facility_wide' => 'dam-1',
    ];

    private const CATEGORIES = [
        'fruit-trees' => 'orange-tree-fruiting',
        'vegetable-seedlings' => 'veg-seedlings-1',
    ];

    /** plant slug => photos, first is the main one */
    private const PLANTS = [
        'grafted-hass-avocado' => ['avocado-fruiting'],
        'grafted-orange' => ['pixie-orange-potted', 'orange-tree-fruiting'],
        'spinach' => ['spinach-seedlings'],
        'cabbage' => ['veg-seedling-plug'],
        'sukuma-matumbo' => ['veg-seedlings-2'],
    ];

    /** [photo, caption, gallery group] */
    private const GALLERY = [
        ['seedling-beds-1', 'Seedling beds, full to the end', 'nursery'],
        ['greenhouse-beds-1', 'Inside the greenhouse', 'nursery'],
        ['dam-1', 'Our dam, the water behind year-round production', 'nursery'],
        ['fruit-seedlings-shade-net', 'Fruit tree seedlings under the shade net', 'plants'],
        ['avocado-fruiting', 'Avocado tree in fruit', 'plants'],
        ['orange-tree-fruiting', 'Orange tree in fruit', 'plants'],
        ['seedling-beds-3', 'Long seedling beds', 'nursery'],
        ['pixie-orange-potted', 'Pixie orange in fruit', 'plants'],
        ['potted-seedlings', 'Seedlings in grow bags', 'plants'],
        ['dam-3', 'The dam', 'nursery'],
        ['pawpaw-fruiting', 'Pawpaw in fruit', 'plants'],
        ['tall-seedlings', 'Young trees ready to go', 'plants'],
        ['veg-seedlings-1', 'Vegetable seedlings ready for transplanting', 'plants'],
        ['greenhouse-beds-2', 'Greenhouse beds', 'nursery'],
        ['seedling-beds-2', 'Seedling beds', 'nursery'],
        ['spinach-seedlings', 'Spinach seedlings', 'plants'],
    ];

    public function run(): bool
    {
        if (! is_file($this->source('dam-1'))) {
            return false;
        }

        foreach (self::SETTINGS as $key => $name) {
            Setting::put($key, $this->copy($name));
        }
        foreach (self::CATEGORIES as $slug => $name) {
            Category::where('slug', $slug)->update(['image_path' => $this->copy($name)]);
        }

        foreach (self::PLANTS as $slug => $names) {
            $plant = Plant::where('slug', $slug)->first();
            if (! $plant) {
                continue;
            }
            // Replace only our placeholder or an empty gallery; photos staff uploaded stay.
            $plant->images()->where('path', 'site/brand/category-fruit-trees.webp')->delete();
            if ($plant->images()->exists()) {
                continue;
            }
            foreach ($names as $i => $name) {
                PlantImage::create(['plant_id' => $plant->id, 'path' => $this->copy($name), 'alt' => $plant->name, 'sort_order' => $i + 1]);
            }
        }

        // Farm photos go first: move the rest down (sort_order is unsigned in MySQL).
        $new = collect(self::GALLERY)->reject(fn ($g) => GalleryImage::where('path', "site/farm/{$g[0]}.webp")->exists());
        if ($new->isNotEmpty()) {
            GalleryImage::query()->increment('sort_order', count(self::GALLERY));
        }
        foreach (self::GALLERY as $i => [$name, $caption, $group]) {
            GalleryImage::updateOrCreate(['path' => $this->copy($name)], ['caption' => $caption, 'category' => $group, 'sort_order' => $i]);
        }

        return true;
    }

    private function source(string $name, string $suffix = ''): string
    {
        return database_path("seeders/data/farm/{$name}{$suffix}.webp");
    }

    private function copy(string $name): string
    {
        foreach (['', '-sm', '-thumb'] as $suffix) {
            $target = "site/farm/{$name}{$suffix}.webp";
            if (! Storage::disk('public')->exists($target)) {
                Storage::disk('public')->put($target, file_get_contents($this->source($name, $suffix)));
            }
        }

        return "site/farm/{$name}.webp";
    }
}
