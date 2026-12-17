<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * 17 Dec 2026: the nursery is open Monday to Sunday. Only the days change: the
 * hours staff saved stay, and a value still in [brackets] (not yet confirmed) stays
 * bracketed so it keeps out of the Google listing until the times are confirmed.
 */
class OpenEveryDaySeeder extends Seeder
{
    public const DAYS = 'Monday – Sunday';

    public function run(): void
    {
        $hours = (string) Setting::get('hours', '');
        Setting::put('hours', self::everyDay($hours));
        Cache::forget('settings.all');
    }

    public static function everyDay(string $hours): string
    {
        $bracketed = str_starts_with($hours, '[') && str_ends_with($hours, ']');
        $inner = trim($bracketed ? substr($hours, 1, -1) : $hours);

        // A leading day range such as "Mon–Sat", "Monday - Friday" or "Mon to Sat,".
        $days = '(?:mon|tue|wed|thu|fri|sat|sun)[a-z]*\.?';
        $rest = trim((string) preg_replace("/^{$days}\s*(?:[-–—]|to)\s*{$days}\s*[,:]?\s*/iu", '', $inner, 1));

        $value = $rest === '' ? self::DAYS : self::DAYS.', '.$rest;

        return $bracketed ? "[{$value}]" : $value;
    }
}
