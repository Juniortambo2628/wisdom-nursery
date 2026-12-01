<?php

namespace Database\Seeders;

use App\Enums\SoldAs;
use App\Models\Plant;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Call with Aldo (1 Dec 2026):
 *  - "remove all the prices": prices are hidden (Site settings → Ordering → Show prices,
 *    which turns them back on); every plant is ordered by quote meanwhile;
 *  - plants listed as "Potted" are listed as "Grafted";
 *  - Popular this season: the mango in place of the Ashoka tree.
 */
class AldoCallSeeder extends Seeder
{
    public function run(): void
    {
        // Tests keep prices on (checkout and M-Pesa are tested with them); the hidden mode has its own test.
        if (setting('show_prices') === null && ! app()->runningUnitTests()) {
            Setting::put('show_prices', '0');
        }

        Plant::where('sold_as', SoldAs::Potted->value)->update(['sold_as' => SoldAs::Grafted->value]);

        $ashoka = Plant::where('slug', 'ashoka-tree')->where('is_featured', true)->first();
        if ($ashoka) {
            $ashoka->update(['is_featured' => false]);
            Plant::where('slug', 'grafted-tommy-mango')->update(['is_featured' => true, 'is_active' => true]);
        }
    }
}
