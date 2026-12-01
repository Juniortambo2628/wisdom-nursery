<?php

namespace Database\Seeders;

use App\Models\Plant;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Product codes from the nursery's price list "PRICELIST - VEGETABLES" (updated
 * 1 Dec 2026, the version with the -VG key), as the client asked: "stick to the codes
 * on column one". A code is only set where the plant has none, so staff edits stay.
 *
 * Also brings back "Wisdom Propagation Nursery" (Aldo, 1 Dec) in the site text that
 * the dashboard holds.
 */
class ProductCodesSeeder extends Seeder
{
    /** slug => code */
    private const CODES = [
        'spring-onions' => 'SPRING-01-VG',
        'leeks' => 'LE-02-VG',
        'onion' => 'BU-ON-03-VG',
        'sukuma-matumbo' => 'SU-04-VG',
        'spinach' => 'SPI-05-VG',
        'managu' => 'MAN-06-VG',
        'terere' => 'TER-07-VG',
        'cabbage' => 'CAB-08-VG',
        'eggplant' => 'EGPL-09-VG',
        'curly-kale' => 'CURKAL-10-VG',
        'lettuce' => 'LETT-11-VG',
        'red-cabbage' => 'REDCAB-12-VG',
        'broccoli' => 'BROC-13-VG',
        'cauliflower' => 'CAUL-14-VG',
        'hot-pepper' => 'HOTP-15-VG',
        'tomato-ansal-f1' => 'ASAL-T-16-VG',
        'hoho-superbell' => 'GREEN-C-17-VG',
        'cucumber' => 'CUCUM-18-VG',
        'beetroot' => 'BEET-19-VG',
        'courgette' => 'COURGE-20-VG',
        'coloured-capsicum' => 'COLOUCAPS-21-VG',
        'strawberry-chandler' => 'STRAWCHAND-22-VG',
        'strawberry-akihime' => 'STRAWAKI-23-VG',
        'grafted-hass-avocado' => 'AVAHASS-24-VG',
        'grafted-orange' => 'PIXIE-25-VG',
        'pomegranate' => 'POME-26-VG',
    ];

    public function run(): void
    {
        foreach (self::CODES as $slug => $code) {
            if (! Plant::where('code', $code)->exists()) {
                Plant::where('slug', $slug)->whereNull('code')->update(['code' => $code]);
            }
        }

        foreach (Setting::query()->get() as $setting) {
            $value = (string) $setting->value;
            if (str_contains($value, 'Wisdom Nursery') || str_contains($value, 'WISDOM NURSERY')) {
                $setting->update(['value' => str_replace(['Wisdom Nursery', 'WISDOM NURSERY'], ['Wisdom Propagation Nursery', 'WISDOM PROPAGATION NURSERY'], $value)]);
            }
        }
        \Illuminate\Support\Facades\Cache::forget('settings.all');
    }
}
