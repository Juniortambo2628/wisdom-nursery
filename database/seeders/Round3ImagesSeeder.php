<?php

namespace Database\Seeders;

use App\Models\GalleryImage;
use App\Models\Plant;
use App\Models\PlantImage;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Round 3 images (2 Dec 2026), made from the prompts for Aldo's review: the nursery at
 * scale (large home-page photo), Tree grafting card, Grafted Tommy Mango, a young Hass
 * avocado ("small and big") and Grafted Purple Passion.
 */
class Round3ImagesSeeder extends Seeder
{
    /** plant slug => [photo, put it first?] */
    private const PLANTS = [
        'grafted-tommy-mango' => ['mango-tommy', true],
        'grafted-purple-passion' => ['purple-passion', true],
        'grafted-hass-avocado' => ['avocado-young', false], // after the tree in fruit
        'queen-palm' => ['queen-palm', true],
    ];

    public function run(): bool
    {
        if (! is_file($this->source('nursery-at-scale'))) {
            return false;
        }

        if (in_array(setting('service_4_image'), [null, '', 'site/brand/service-crop-info.webp'], true)) {
            Setting::put('service_4_image', $this->copy('service-tree-grafting'));
        }

        foreach (self::PLANTS as $slug => [$name, $first]) {
            $plant = Plant::where('slug', $slug)->first();
            if (! $plant || $plant->images()->where('path', "site/round3/{$name}.webp")->exists()) {
                continue;
            }
            $sort = $first ? (int) $plant->images()->min('sort_order') - 1 : (int) $plant->images()->max('sort_order') + 1;
            if ($first && $sort < 0) {
                $plant->images()->increment('sort_order', 1 - $sort);
                $sort = 0;
            }
            PlantImage::create(['plant_id' => $plant->id, 'path' => $this->copy($name), 'alt' => $plant->name, 'sort_order' => max(0, $sort)]);
        }

        // Large photo at the bottom of the home page = the first gallery photo.
        if (! GalleryImage::where('path', 'site/round3/nursery-at-scale.webp')->exists()) {
            GalleryImage::query()->increment('sort_order');
            GalleryImage::create(['path' => $this->copy('nursery-at-scale'), 'caption' => 'Our nursery beds, shade nets and dam', 'category' => 'nursery', 'sort_order' => 0]);
        }

        return true;
    }

    private function source(string $name, string $suffix = ''): string
    {
        return database_path("seeders/data/round3/{$name}{$suffix}.webp");
    }

    private function copy(string $name): string
    {
        foreach (['', '-sm', '-thumb'] as $suffix) {
            Storage::disk('public')->put("site/round3/{$name}{$suffix}.webp", file_get_contents($this->source($name, $suffix)));
        }

        return "site/round3/{$name}.webp";
    }
}
