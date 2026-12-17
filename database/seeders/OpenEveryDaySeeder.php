<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * 17 Dec 2026: the nursery is open Monday to Sunday, round the clock, and the
 * client asked for no times on the site. Runs once; staff can change it later in
 * Site settings.
 */
class OpenEveryDaySeeder extends Seeder
{
    public const DAYS = 'Monday – Sunday';

    public function run(): void
    {
        Setting::put('hours', self::DAYS);
        Cache::forget('settings.all');
    }
}
