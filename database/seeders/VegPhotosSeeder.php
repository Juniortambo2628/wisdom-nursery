<?php

namespace Database\Seeders;

use App\Models\Plant;
use App\Models\PlantImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Seedling-tray product photos (generated from the Round 4 prompts, 2 Dec 2026), each
 * showing a full tray with the grown vegetable on its edge. Added only to plants that
 * have no photo yet. Later batches: add their files to data/veg and their lines below,
 * then copy this class under a new name so it runs again.
 */
class VegPhotosSeeder extends Seeder
{
    /** photo (database/seeders/data/veg/*.webp) => plant slugs */
    protected const PHOTOS = [
        'tomato' => ['tomato-ansal-f1', 'tomato-bigrock-f1', 'tomato-rafano', 'tomato-ranger', 'tomato-safa', 'tomato-kilele'],
        'hoho-superbell' => ['hoho-superbell'],
        'coloured-capsicum' => ['coloured-capsicum'],
        'hot-pepper' => ['hot-pepper'],
        'eggplant' => ['eggplant'],
        'cucumber' => ['cucumber'],
        'courgette' => ['courgette'],
        'melon-sukari' => ['melon-sukari-f1'],
    ];

    public function run(): void
    {
        foreach (static::PHOTOS as $name => $slugs) {
            if (! is_file(database_path("seeders/data/veg/{$name}.webp"))) {
                continue;
            }
            foreach (Plant::whereIn('slug', $slugs)->whereDoesntHave('images')->get() as $plant) {
                PlantImage::create(['plant_id' => $plant->id, 'path' => $this->copy($name), 'alt' => $plant->name, 'sort_order' => 1]);
            }
        }
    }

    private function copy(string $name): string
    {
        foreach (['', '-sm', '-thumb'] as $suffix) {
            $target = "site/veg/{$name}{$suffix}.webp";
            if (! Storage::disk('public')->exists($target)) {
                Storage::disk('public')->put($target, file_get_contents(database_path("seeders/data/veg/{$name}{$suffix}.webp")));
            }
        }

        return "site/veg/{$name}.webp";
    }
}
