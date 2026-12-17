<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Runs on every deploy (deploy/remote.sh). Each content seeder runs ONCE per
 * database and is then recorded in `settings` as "seeded:<Class>", so later
 * deploys never overwrite what the team has edited in the dashboard, while new
 * seeders added later still run on the next deploy.
 *
 * A seeder that cannot run yet (e.g. the plant import before its CSV is in the
 * repo) returns false from run() and is retried on the next deploy.
 */
class DatabaseSeeder extends Seeder
{
    /** @var list<class-string<Seeder>> */
    private array $once = [
        CategorySeeder::class,
        SettingsSeeder::class,
        PlantImportSeeder::class,
        FruitTreeSeeder::class,
        PostSeeder::class,
        TeamSeeder::class,
        GallerySeeder::class,
        SitePhotosSeeder::class,
        ResponsivePhotosSeeder::class,
        GuideDraftsSeeder::class,
        TestimonialSeeder::class,
        VegetableTraySeeder::class,
        ClientContentSeeder::class,
        PhotoRefreshSeeder::class,
        TeamPhotoSeeder::class,
        HeroPhotoSeeder::class,
        ServicesSeeder::class,
        TipsBannerSeeder::class,
        PageHeaderPhotosSeeder::class,
        TestimonialPhotoSeeder::class,
        NarrativeSeeder::class,
        OrnamentalCypressSeeder::class,
        NarrativeClimateSeeder::class,
        OptimizeImagesSeeder::class, // compresses every photo the seeders above added
        GeneratedImagesSeeder::class, // ships with its own small copies
        ClientCopySeeder::class,
        BriefPlantsSeeder::class,
        ShopFocusSeeder::class,
        BrandImagesSeeder::class,
        AldoReviewSeeder::class,
        PriceListSeeder::class,
        ProductCodesSeeder::class,
        AldoCallSeeder::class,
        FarmPhotosSeeder::class,
        AldoRound3Seeder::class,
        Round3ImagesSeeder::class,
        QueenPalmSeeder::class,
        VegPhotosSeeder::class,
        VegPhotosBatch2Seeder::class,
        VegPhotosBatch3Seeder::class,
        AppleMangoPhotoSeeder::class,
        NurseryPhotosDec8Seeder::class,
        HideTeamSeeder::class,
        OpenEveryDaySeeder::class,
    ];

    public function run(): void
    {
        foreach ($this->once as $class) {
            $key = 'seeded:'.class_basename($class);
            if (Setting::get($key)) {
                continue;
            }

            $done = $this->resolve($class)->run();
            if ($done !== false) {
                Setting::put($key, now()->toIso8601String());
                $this->command?->info("Seeded {$class}");
            }
        }
    }
}
