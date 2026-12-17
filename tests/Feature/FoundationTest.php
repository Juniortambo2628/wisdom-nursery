<?php

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Plant;
use App\Models\Post;
use App\Models\Setting;

it('runs every content seeder once and is safe to re-run on each deploy', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $this->seed();
    Setting::put('phone', '+254 700 000 000'); // team edits a value in the dashboard

    $this->seed();

    expect(Category::count())->toBe(5)
        ->and(Post::count())->toBe(6)
        ->and(Post::published()->count())->toBe(0) // launch guides are drafts
        ->and(Setting::get('phone'))->toBe('+254 700 000 000')
        ->and(Setting::get('seeded:CategorySeeder'))->not->toBeNull()
        ->and(Setting::get('seeded:PlantImportSeeder'))->not->toBeNull()
        ->and(Plant::count())->toBe(82)                       // 33 + 4 grafted fruit + 13 veg trays + 2 cypress + 6 brief + 18 price list + purple passion + 5 from Aldo's 8 Dec photos
        ->and(Plant::where('is_featured', true)->count())->toBe(6) // incl. Italian and Lemon Cypress
        ->and(Plant::has('images')->count())->toBe(77) // 42 + 13 (batch 1) + 7 (batch 2) + 9 (batch 3) + Apple Mango + 5 new (8 Dec)
        ->and(Setting::get('image_hero'))->toBe('site/brand/header-services.webp') // generated brand set (30 Nov)
        ->and(\App\Models\GalleryImage::whereNull('path')->count())->toBe(0);
});

it('numbers orders from WN-1001', function () {
    $first = Order::factory()->create();
    $second = Order::factory()->create();

    expect($first->fresh()->number)->toBe('WN-'.($first->id + 1000))
        ->and($second->fresh()->number)->toBe('WN-'.($second->id + 1000))
        ->and($first->public_token)->toHaveLength(40);
});

it('stamps the status timestamp when an order changes status', function () {
    $order = Order::factory()->create();

    $order->transitionTo(OrderStatus::Ready);

    expect($order->fresh()->status)->toBe(OrderStatus::Ready)
        ->and($order->fresh()->ready_at)->not->toBeNull();
});

it('labels plant availability for the shop list', function () {
    expect(Plant::factory()->create()->availabilityLabel())->toBe('Ready now')
        ->and(Plant::factory()->readyInWeeks(3)->create()->availabilityLabel())->toBe('Ready in 3 weeks')
        ->and(Plant::factory()->outOfStock()->create()->availabilityLabel())->toBe('Out of stock')
        ->and(Plant::factory()->create(['stock_qty' => 0])->isBuyable())->toBeFalse();
});

it('fills the launch guides as drafts without overwriting edited ones', function () {
    $this->seed(\Database\Seeders\CategorySeeder::class);
    $this->seed(\Database\Seeders\PostSeeder::class);
    Post::where('slug', 'repotting-without-stress')->update(['body' => '<p>Written by the team.</p>']);

    $this->seed(\Database\Seeders\GuideDraftsSeeder::class);

    expect(Post::where('slug', 'how-to-plant-a-tree-seedling')->value('title'))->toBe('How to plant a tree seedling')
        ->and(Post::where('slug', 'how-to-plant-a-tree-seedling')->value('body'))->toContain('graft joint')
        ->and(Post::where('slug', 'repotting-without-stress')->value('body'))->toBe('<p>Written by the team.</p>')
        ->and(Post::published()->count())->toBe(0);
});

it('adds the vegetable trays with the client\'s prices, not yet in stock', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $this->seed();

    $veg = Plant::whereHas('category', fn ($q) => $q->where('slug', 'vegetable-seedlings'))->get();
    expect($veg)->toHaveCount(28) // 13 from 27 Nov + 15 from the 1 Dec price list
        ->and($veg->firstWhere('name', 'Tomato Ansal F1')->price)->toBe(1800) // repriced 1 Dec
        ->and($veg->firstWhere('name', 'Onion')->price)->toBe(500) // repriced 1 Dec
        ->and($veg->every(fn ($p) => $p->sold_as === \App\Enums\SoldAs::Tray && $p->stock_qty === 0))->toBeTrue();
});

it('fills the client\'s details without overwriting what staff changed', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $this->seed(\Database\Seeders\SettingsSeeder::class);
    Setting::put('address', 'Edited by staff');
    $this->seed();

    expect(Setting::get('address'))->toBe('Edited by staff')
        ->and(Setting::get('about_text'))->toStartWith('Located in the warm, fertile heart of Kitui County') // the client's brief
        ->and(Setting::get('till_number'))->toBe('303030')
        ->and(Setting::get('mpesa_account'))->toBe('2043089423')
        ->and(Setting::get('image_story_main'))->toBe('site/farm/dam-2.webp') // the dam (Aldo, 1 Dec)
        ->and(\App\Models\TeamMember::where('name', '[Name]')->count())->toBe(0)
        ->and(\App\Models\TeamMember::where('role', 'like', 'In-charge, %')->count())->toBe(5)
        ->and(\App\Models\TeamMember::count())->toBe(20) // 14 from the staff list + 6 more in the team photos
        ->and(\App\Models\TeamMember::whereNull('photo_path')->pluck('name')->all())->toBe(['Jackline Nduku']);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists('site/nursery-36.webp');
});

it('swaps the old site photos for the current ones but keeps staff uploads and product photos', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $this->seed(\Database\Seeders\CategorySeeder::class);
    $this->seed(\Database\Seeders\SettingsSeeder::class);
    $this->seed(\Database\Seeders\SitePhotosSeeder::class);
    Setting::put('image_story_small', 'site/01JSTAFFUPLOAD.jpg'); // uploaded in Site settings → Photos
    $this->seed(\Database\Seeders\PlantImportSeeder::class);
    $productPhotos = \App\Models\PlantImage::pluck('path')->all();

    $this->seed(\Database\Seeders\PhotoRefreshSeeder::class);

    expect(Setting::get('image_hero'))->toBe('site/nursery-45.webp')
        ->and(Setting::get('image_story_small'))->toBe('site/01JSTAFFUPLOAD.jpg')
        ->and(\App\Models\Category::where('slug', 'tree-seedlings')->value('image_path'))->toBe('site/nursery-43.webp')
        ->and(\App\Models\GalleryImage::where('path', 'site/nursery-24.webp')->exists())->toBeFalse()
        ->and(\App\Models\GalleryImage::where('path', 'site/nursery-48.webp')->exists())->toBeTrue()
        ->and(\App\Models\PlantImage::pluck('path')->all())->toBe($productPhotos);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists(['site/nursery-45.webp', 'site/nursery-45-sm.webp']);
});

it('uses the client\'s own wording, without overwriting staff edits', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $this->seed(\Database\Seeders\SettingsSeeder::class);
    Setting::put('how_we_grow_1', 'Written by staff');
    $this->seed();

    expect(Setting::get('how_we_grow_1'))->toBe('Written by staff')
        ->and(Setting::get('site_tagline'))->toBe('Growing Green. Cultivating Prosperity.')
        ->and(Setting::get('advantage_5_title'))->toBe('Serving Kenya and Beyond')
        ->and(Plant::where('slug', 'bougainvillea')->value('is_active'))->toBeFalse();
    $this->get('/')->assertSee('Growing Green.')->assertSee('Why Choose Wisdom Propagation Nursery?')->assertSee('Our Commitment')
        ->assertSee('Quality Ornamental Plants, Grafted Fruit Trees and Horticultural Seedlings')
        ->assertDontSee('Bougainvillea');
    $this->get('/about')->assertSee('Located in the warm, fertile heart of Kitui County');
});

it('replaces the first, Kitui-heavy wording on sites where it already ran', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $this->seed();
    Setting::put('advantage_title', 'Raised tough in semi-arid Kitui.');   // as the first version left it
    Setting::put('story_title', 'Toughened in Kitui, ready for your land.');
    Setting::put('seeded:NarrativeClimateSeeder', null);

    $this->seed();

    expect(Setting::get('advantage_title'))->toBe('Raised tough in a semi-arid climate.')
        ->and(Setting::get('story_title'))->toBe('Toughened by the climate, ready for your land.');
});

it('puts every generated brand image in its slot once, then keeps later dashboard changes', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $this->seed();

    expect(Post::where('slug', 'caring-for-young-trees-in-the-first-year')->value('image_path'))->toBe('site/brand/tip-young-trees.webp')
        ->and(Setting::get('image_quote_banner'))->toBe('site/brand/header-quote.webp')
        ->and(Setting::get('service_5_image'))->toBe('site/brand/service-ornamentals.webp')
        ->and(Category::where('slug', 'indoor-plants')->value('image_path'))->toBe('site/brand/category-indoor-plants.webp');
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists('site/brand/tip-watering-thumb.webp');

    Category::where('slug', 'indoor-plants')->update(['image_path' => 'categories/uploaded-later.jpg']);
    $this->seed();
    expect(Category::where('slug', 'indoor-plants')->value('image_path'))->toBe('categories/uploaded-later.jpg');
});

it('applies the 1 Dec price list', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $this->seed();

    expect(Plant::where('slug', 'cabbage')->value('price'))->toBe(1000)
        ->and(Plant::where('slug', 'onion')->value('price'))->toBe(500)
        ->and(Plant::where('slug', 'tomato-ansal-f1')->value('price'))->toBe(1800)
        ->and(Plant::where('slug', 'grafted-orange')->first()->only('name', 'price', 'is_active'))->toBe(['name' => 'Grafted Pixie Orange', 'price' => 150, 'is_active' => true])
        ->and(Plant::where('slug', 'courgette')->value('price'))->toBe(8000)
        ->and(Plant::where('slug', 'pomegranate')->value('price'))->toBe(200)
        ->and(Plant::where('sold_as', 'potted')->count())->toBe(0) // listed as Grafted (call with Aldo)
        ->and(Plant::where('slug', 'grafted-tommy-mango')->value('is_featured'))->toBeTrue();
});

it('puts the farm photos first in the gallery without negative sort orders', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $this->seed();

    expect(\App\Models\GalleryImage::min('sort_order'))->toBeGreaterThanOrEqual(0)
        ->and(\App\Models\GalleryImage::orderBy('sort_order')->value('path'))->toBe('site/round3/nursery-at-scale.webp') // nursery at scale leads (2 Dec)
        ->and(Plant::where('slug', 'grafted-tommy-mango')->first()->primaryImage->path)->toBe('site/round3/mango-tommy.webp')
        ->and(Plant::where('slug', 'grafted-hass-avocado')->first()->images()->count())->toBe(2)
        ->and(Plant::where('slug', 'queen-palm')->first()->primaryImage->path)->toBe('site/round3/queen-palm.webp')
        ->and(Setting::get('service_4_title'))->toBe('Tree grafting');
});

it('shows the nursery as open Monday to Sunday, keeping the hours staff saved', function () {
    $everyDay = fn (string $h) => \Database\Seeders\OpenEveryDaySeeder::everyDay($h);
    expect($everyDay('[Mon–Sat 8:00am – 5:00pm]'))->toBe('[Monday – Sunday, 8:00am – 5:00pm]')
        ->and($everyDay('Mon - Fri, 7:30am – 6:00pm'))->toBe('Monday – Sunday, 7:30am – 6:00pm')
        ->and($everyDay('Monday to Saturday 8am-5pm'))->toBe('Monday – Sunday, 8am-5pm')
        ->and($everyDay('8:00am – 5:00pm'))->toBe('Monday – Sunday, 8:00am – 5:00pm');

    \App\Models\Setting::put('hours', 'Mon–Sat 8:00am – 5:00pm');
    $this->seed(\Database\Seeders\OpenEveryDaySeeder::class);
    $this->get('/contact')->assertSee('Monday – Sunday, 8:00am – 5:00pm')->assertDontSee('Mon–Sat');
});
