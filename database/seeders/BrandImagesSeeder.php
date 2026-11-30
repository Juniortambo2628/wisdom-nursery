<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Plant;
use App\Models\PlantImage;
use App\Models\Post;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * The full set of generated brand images (30 Nov 2026), each put in the slot it was
 * made for. At the owner's request this REPLACES whatever is in those slots, dashboard
 * uploads included (once: anything changed in the dashboard afterwards stays).
 * Files live under site/brand/ so browsers fetch them fresh.
 */
class BrandImagesSeeder extends Seeder
{
    private const POSTS = [
        'caring-for-indoor-plants' => 'tip-indoor-plants',
        'watering-how-much-and-how-often' => 'tip-watering',
        'repotting-without-stress' => 'tip-repotting',
        'how-to-plant-a-tree-seedling' => 'tip-planting-a-tree',
        'choosing-trees-for-your-land' => 'tip-choosing-trees',
        'caring-for-young-trees-in-the-first-year' => 'tip-young-trees',
    ];

    private const CATEGORIES = [
        'fruit-trees' => 'category-fruit-trees',
        'ornamentals-palms' => 'category-ornamentals',
        'vegetable-seedlings' => 'category-vegetable-seedlings',
        'indoor-plants' => 'category-indoor-plants',
        'tree-seedlings' => 'category-tree-seedlings',
    ];

    private const SETTINGS = [
        // Services page
        'image_services_banner' => 'header-services',
        'service_1_image' => 'service-seed',
        'service_2_image' => 'service-cuttings',
        'service_3_image' => 'service-agronomy',
        'service_4_image' => 'service-crop-info',
        'service_5_image' => 'service-ornamentals',
        'image_quote_banner' => 'header-quote',
        // Home, About and How we grow: pictures that match the wording
        'image_hero' => 'header-services',
        'image_story_main' => 'tip-watering',
        'image_story_small' => 'tip-repotting',
        'image_about_banner' => 'tip-choosing-trees',
        'image_step_1' => 'service-seed',
        'image_step_2' => 'service-crop-info',
        'image_step_3' => 'category-tree-seedlings',
        'image_step_4' => 'tip-planting-a-tree',
    ];

    public function run(): bool
    {
        if (! is_file($this->source('header-quote'))) {
            return false;
        }

        foreach (self::POSTS as $slug => $name) {
            Post::where('slug', $slug)->update(['image_path' => $this->copy($name)]);
        }
        foreach (self::CATEGORIES as $slug => $name) {
            Category::where('slug', $slug)->update(['image_path' => $this->copy($name)]);
        }
        foreach (self::SETTINGS as $key => $name) {
            Setting::put($key, $this->copy($name));
        }

        // The grafted fruit trees' placeholder photo follows the new fruit-trees image.
        PlantImage::where('path', 'site/category-fruit-trees.webp')->update(['path' => $this->copy('category-fruit-trees')]);

        return true;
    }

    private function source(string $name, string $suffix = ''): string
    {
        return database_path("seeders/data/brand/{$name}{$suffix}.webp");
    }

    private function copy(string $name): string
    {
        foreach (['', '-sm', '-thumb'] as $suffix) {
            Storage::disk('public')->put("site/brand/{$name}{$suffix}.webp", file_get_contents($this->source($name, $suffix)));
        }

        return "site/brand/{$name}.webp";
    }
}
