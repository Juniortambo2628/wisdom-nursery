<?php

namespace Database\Seeders;

use App\Enums\Availability;
use App\Models\Category;
use App\Models\Plant;
use App\Models\PlantImage;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Lines the site up with the client's brief (ornamentals, grafted fruit trees and
 * seedlings), 30 Nov 2026:
 *  - page photos that match the wording (AI images until the photographer's arrive);
 *  - categories ordered Fruit trees, Ornamentals & palms, Vegetable seedlings, …;
 *  - "Popular this season" leads with fruit trees and ornamentals;
 *  - core products without a stock count show "Available to order" (quote) instead
 *    of "Out of stock";
 *  - the grafted fruit trees get a photo (the fruit-trees image) until real ones arrive.
 * Each change only applies where staff have not changed the thing themselves.
 */
class ShopFocusSeeder extends Seeder
{
    /** photo slot => generated image (database/seeders/data/generated/*.webp) */
    private const PHOTOS = [
        'image_hero' => 'header-services',
        'image_story_main' => 'tip-watering',
        'image_story_small' => 'tip-repotting',
        'image_about_banner' => 'tip-choosing-trees',
        'image_step_1' => 'service-seed',
        'image_step_2' => 'service-crop-info',
        'image_step_3' => 'category-tree-seedlings',
        'image_step_4' => 'tip-planting-a-tree',
    ];

    private const ORDER = ['fruit-trees', 'ornamentals-palms', 'vegetable-seedlings', 'indoor-plants', 'tree-seedlings'];

    private const ORIGINAL_ORDER = ['fruit-trees', 'vegetable-seedlings', 'ornamentals-palms', 'indoor-plants', 'tree-seedlings'];

    private const ORIGINAL_FEATURED = ['Bird of Paradise', 'Golden Palm', 'Grevillea Robusta', 'Swiss Cheese Plant'];

    private const FEATURED = ['grafted-hass-avocado', 'lemon-tree', 'ashoka-tree', 'golden-palm'];

    public function run(): bool
    {
        if (! is_file($this->source('header-services'))) {
            return false;
        }

        foreach (self::PHOTOS as $key => $name) {
            $current = setting($key);
            if (blank($current) || preg_match('#^site/nursery-\d+\.webp$#', $current)) {
                Setting::put($key, $this->copy($name));
            }
        }

        if (Category::orderBy('sort_order')->pluck('slug')->all() === self::ORIGINAL_ORDER) {
            foreach (self::ORDER as $i => $slug) {
                Category::where('slug', $slug)->update(['sort_order' => $i]);
            }
        }

        $featured = Plant::where('is_featured', true)->orderBy('name')->pluck('name')->all();
        if ($featured === self::ORIGINAL_FEATURED) {
            Plant::query()->update(['is_featured' => false]);
            Plant::whereIn('slug', self::FEATURED)->update(['is_featured' => true]);
        }

        $core = Category::whereIn('slug', ['fruit-trees', 'ornamentals-palms', 'vegetable-seedlings'])->pluck('id');
        Plant::whereIn('category_id', $core)->where('is_active', true)->where('stock_qty', 0)
            ->where('availability', Availability::Ready->value)
            ->update(['availability' => Availability::OnRequest->value]);

        $photo = $this->copy('category-fruit-trees');
        Plant::where('slug', 'like', 'grafted-%')->where('is_active', true)->whereDoesntHave('images')->get()
            ->each(fn ($p) => PlantImage::create(['plant_id' => $p->id, 'path' => $photo, 'alt' => $p->name, 'sort_order' => 1]));

        return true;
    }

    private function source(string $name, string $suffix = ''): string
    {
        return database_path("seeders/data/generated/{$name}{$suffix}.webp");
    }

    private function copy(string $name): string
    {
        foreach (['', '-sm', '-thumb'] as $suffix) {
            $target = "site/{$name}{$suffix}.webp";
            if (! Storage::disk('public')->exists($target)) {
                Storage::disk('public')->put($target, file_get_contents($this->source($name, $suffix)));
            }
        }

        return "site/{$name}.webp";
    }
}
