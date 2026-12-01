<?php

namespace Database\Seeders;

use App\Enums\Availability;
use App\Enums\SoldAs;
use App\Models\Category;
use App\Models\Plant;
use Illuminate\Database\Seeder;

/**
 * Aldo's price list (1 Dec 2026): seedlings priced each and per tray, every tray
 * holding 442 seedlings. Updates the products already on the site (only where the
 * price is still the one this project entered, so a dashboard edit is kept) and adds
 * the new ones as "Available to order" until stock counts and photos come.
 */
class PriceListSeeder extends Seeder
{
    /** slug => [price before, new price, description or null] */
    private const UPDATES = [
        'cabbage' => [800, 1000, 'Tray of 442 seedlings, KSh 2.50 per seedling.'],
        'spinach' => [800, 800, 'Tray of 442 seedlings, KSh 2 per seedling.'],
        'sukuma-matumbo' => [800, 800, 'Kale (sukuma wiki). Tray of 442 seedlings, KSh 2 per seedling.'],
        'hoho-superbell' => [1200, 2000, 'Green capsicum (hoho). Tray of 442 seedlings, KSh 5 per seedling.'],
        'onion' => [1600, 500, 'Bulb onion. Tray of 442 seedlings, KSh 1 per seedling.'],
        'tomato-ansal-f1' => [1900, 1800, 'Tray of 442 seedlings, KSh 4.50 per seedling.'],
    ];

    /** [name, category, sold as, price, description] */
    private const NEW = [
        ['Managu', 'vegetable-seedlings', 'tray', 800, 'African nightshade. Tray of 442 seedlings, KSh 2 per seedling.'],
        ['Terere', 'vegetable-seedlings', 'tray', 800, 'Amaranth. Tray of 442 seedlings, KSh 2 per seedling.'],
        ['Courgette', 'vegetable-seedlings', 'tray', 8000, 'Tray of 442 seedlings, KSh 20 per seedling.'],
        ['Curly Kale', 'vegetable-seedlings', 'tray', 1200, 'Tray of 442 seedlings, KSh 3 per seedling.'],
        ['Broccoli', 'vegetable-seedlings', 'tray', 1600, 'Tray of 442 seedlings, KSh 4 per seedling.'],
        ['Cauliflower', 'vegetable-seedlings', 'tray', 1600, 'Tray of 442 seedlings, KSh 4 per seedling.'],
        ['Cucumber', 'vegetable-seedlings', 'tray', 2000, 'Tray of 442 seedlings, KSh 5 per seedling.'],
        ['Beetroot', 'vegetable-seedlings', 'tray', 2000, 'Tray of 442 seedlings, KSh 5 per seedling.'],
        ['Eggplant', 'vegetable-seedlings', 'tray', 1200, 'Tray of 442 seedlings, KSh 3 per seedling.'],
        ['Coloured Capsicum', 'vegetable-seedlings', 'tray', 8000, 'Tray of 442 seedlings, KSh 20 per seedling.'],
        ['Lettuce', 'vegetable-seedlings', 'tray', 0, 'Tray of 442 seedlings, KSh 3 per seedling. Ask us for the tray price.'],
        ['Spring Onions', 'vegetable-seedlings', 'tray', 500, 'Tray of 442 seedlings, KSh 1 per seedling.'],
        ['Leeks', 'vegetable-seedlings', 'tray', 500, 'Tray of 442 seedlings, KSh 1 per seedling.'],
        ['Red Cabbage', 'vegetable-seedlings', 'tray', 1200, 'Tray of 442 seedlings, KSh 3 per seedling.'],
        ['Hot Pepper', 'vegetable-seedlings', 'tray', 1600, 'Tray of 442 seedlings, KSh 4 per seedling.'],
        ['Strawberry Chandler', 'fruit-trees', 'per_plant', 50, 'Strawberry plant, Chandler variety.'],
        ['Strawberry Akihime', 'fruit-trees', 'per_plant', 100, 'Strawberry plant, Akihime variety.'],
        ['Pomegranate', 'fruit-trees', 'per_plant', 200, 'Pomegranate seedling.'],
    ];

    public function run(): void
    {
        foreach (self::UPDATES as $slug => [$before, $price, $description]) {
            Plant::where('slug', $slug)->where('price', $before)->update(['price' => $price, 'description' => $description]);
        }

        // "Pixie 150": the hidden grafted orange is the Pixie orange.
        Plant::where('slug', 'grafted-orange')->where('price', 0)->update([
            'name' => 'Grafted Pixie Orange', 'price' => 150, 'is_active' => true,
            'availability' => Availability::OnRequest->value, 'description' => 'Grafted Pixie orange seedling.',
        ]);

        $sort = (int) Plant::max('sort_order');
        foreach (self::NEW as [$name, $categorySlug, $soldAs, $price, $description]) {
            $slug = (string) str($name)->slug();
            $category = Category::where('slug', $categorySlug)->value('id');
            if (! $category || Plant::where('slug', $slug)->exists()) {
                continue;
            }
            Plant::create([
                'category_id' => $category, 'name' => $name, 'slug' => $slug,
                'sold_as' => SoldAs::from($soldAs), 'price' => $price, 'stock_qty' => 0,
                'availability' => Availability::OnRequest, 'description' => $description,
                'is_active' => true, 'sort_order' => ++$sort, 'source_ref' => 'pricelist-2026-12-01:'.$slug,
            ]);
        }
    }
}
