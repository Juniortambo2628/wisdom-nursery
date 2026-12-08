<?php

namespace App\Filament\Pages;

use App\Commerce\Tax\TaxClass;
use App\Filament\Forms\MediaPicker;
use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/** Contact details, opening hours, till number and the site's words. */
class SiteSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Site settings';

    protected static string $view = 'filament.pages.site-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $values = Setting::allValues();
        // Phone numbers are a list; older data has one number in "phone".
        $values['phones'] = collect(site_phones())->map(fn ($p) => ['number' => $p['number'], 'label' => $p['label']])->all();
        $values['show_prices'] = prices_shown();
        $this->form->fill($values);
    }

    public function form(Form $form): Form
    {
        $t = fn (string $key, string $label) => Forms\Components\TextInput::make($key)->label($label);
        $a = fn (string $key, string $label) => Forms\Components\Textarea::make($key)->label($label)->rows(3)->columnSpanFull();

        return $form->statePath('data')->schema([
            Forms\Components\Tabs::make()->tabs([
                Forms\Components\Tabs\Tab::make('Contact')->columns(2)->schema([
                    Forms\Components\Repeater::make('phones')->label('Phone numbers (shown on site)')
                        ->schema([
                            Forms\Components\TextInput::make('number')->label('Number')->type('tel')->required()->maxLength(30)->placeholder('0712 345 678'),
                            Forms\Components\TextInput::make('label')->label('Label (optional)')->maxLength(30)->placeholder('e.g. Orders, Office, Agronomist'),
                        ])
                        ->columns(2)->defaultItems(1)->minItems(1)->maxItems(4)->reorderable()
                        ->addActionLabel('Add another number')
                        ->helperText('The first number is the main one (used for search engines). Up to four.')
                        ->columnSpanFull(),
                    $t('email', 'Email'),
                    $t('address', 'Address'),
                    $t('hours', 'Opening hours'),
                    $t('directions', 'How to find us')->columnSpanFull(),
                    $t('map_embed_url', 'Google Maps embed URL')->url()->helperText('Google Maps → Share → Embed a map → copy the src link.')->columnSpanFull(),
                    $t('map_link', 'Directions link')->url()->columnSpanFull(),
                    $t('latitude', 'Latitude'), $t('longitude', 'Longitude'),
                    $t('social_facebook', 'Facebook')->url(), $t('social_instagram', 'Instagram')->url(), $t('social_tiktok', 'TikTok')->url(),
                ]),
                Forms\Components\Tabs\Tab::make('Ordering')->columns(2)->schema([
                    Forms\Components\Toggle::make('show_prices')->label('Show prices on the website')->columnSpanFull()
                        ->helperText('Off: no prices are shown and every plant is ordered by quote request (no online checkout). Prices stay saved in Plants.'),
                    $t('till_number', 'M-Pesa till or paybill number shown to customers'),
                    $t('mpesa_account', 'Paybill account number')->helperText('For a paybill only. Leave empty for a till.'),
                    $t('collection_note', 'Collection note'),
                    $t('delivery_areas_summary', 'Delivery areas (short)')->helperText('Shown as "Collect, or delivery to …", e.g. "anywhere in Kenya"'),
                    $t('agronomist_hours', 'Agronomist on WhatsApp (days & hours)'),
                    $a('delivery_text', 'Delivery & collection text'),
                    $a('care_text', 'Planting & care text (plant pages)'),
                ]),
                Forms\Components\Tabs\Tab::make('Home page')->columns(2)->schema([
                    $t('site_tagline', 'Tagline (large headline, e.g. Growing Green. Cultivating Prosperity.)'),
                    $t('hero_pill', 'Subtitle (in the pill above the headline; also in the footer)'),
                    $a('hero_intro', 'Intro under the headline'),
                    $t('story_title', 'Our story heading')->columnSpanFull(),
                    $a('story_text', 'Our story'),
                    $t('stat_1_value', 'Stat 1 number'), $t('stat_1_label', 'Stat 1 label'),
                    $t('stat_2_value', 'Stat 2 number'), $t('stat_2_label', 'Stat 2 label'),
                    $t('stat_3_value', 'Stat 3 number'), $t('stat_3_label', 'Stat 3 label'),
                    $t('stat_4_value', 'Stat 4 number'), $t('stat_4_label', 'Stat 4 label'),
                    $t('how_we_grow_1', 'Step 1: Seed'), $t('how_we_grow_2', 'Step 2: Germination'),
                    $t('how_we_grow_3', 'Step 3: Hardening'), $t('how_we_grow_4', 'Step 4: Dispatch'),
                    Forms\Components\Fieldset::make('Why Choose Wisdom Propagation Nursery? (home and About pages)')->columns(2)->columnSpanFull()->schema([
                        $t('advantage_eyebrow', 'Small label'),
                        $t('advantage_title', 'Heading'),
                        Forms\Components\Textarea::make('advantage_lead')->label('Intro')->rows(3)->columnSpanFull(),
                        ...collect(range(1, 5))->flatMap(fn ($i) => [
                            $t("advantage_{$i}_title", "Point {$i} heading"),
                            Forms\Components\Textarea::make("advantage_{$i}_text")->label("Point {$i} text")->rows(2),
                        ])->all(),
                        $t('advantage_closing', 'Closing line')->columnSpanFull(),
                    ]),
                ]),
                Forms\Components\Tabs\Tab::make('Photos')->schema([
                    Forms\Components\Placeholder::make('photos_help')->hiddenLabel()->content(
                        'Tap a box to upload a photo (from a phone is fine), then press Save at the bottom. Landscape photos suit the wide slots. '
                        .'Other photos are changed where they appear: plant photos in Plants, category cards in Plants → Categories, '
                        .'portraits in Content → Team, and the gallery in Content → Gallery.'),
                    ...collect([
                        'Page headers (wide photo behind the page title)' => [
                            'image_hero' => 'Home page',
                            'image_about_banner' => 'About us',
                            'image_services_banner' => 'Services',
                            'image_shop_banner' => 'Our plants (when no category is chosen)',
                            'image_how_banner' => 'How we grow',
                            'image_gallery_banner' => 'Gallery',
                            'image_tips_banner' => 'Grower tips',
                            'image_contact_banner' => 'Contact',
                            'image_quote_banner' => 'Request a quote',
                        ],
                        'Home page' => [
                            'image_story_main' => 'Our story: large photo',
                            'image_story_small' => 'Our story: small photo',
                            'image_testimonials' => 'Beside the customer quotes',
                        ],
                        'How we grow: the four steps (home page and How we grow page)' => [
                            'image_step_1' => '1. Seed',
                            'image_step_2' => '2. Germination',
                            'image_step_3' => '3. Hardening',
                            'image_step_4' => '4. Dispatch',
                        ],
                        'Our facilities (About us page)' => [
                            'image_facility_1' => 'Photo 1',
                            'image_facility_2' => 'Photo 2',
                            'image_facility_wide' => 'Wide photo',
                        ],
                        'Services page: the five cards (tall photos work best)' => collect(range(1, 5))
                            ->mapWithKeys(fn ($i) => ["service_{$i}_image" => ($i).'. '.(setting("service_{$i}_title") ?: "Service {$i}")])->all(),
                    ])->map(fn ($slots, $heading) => Forms\Components\Section::make($heading)->collapsible()->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                        ->schema(collect($slots)->map(fn ($label, $key) => MediaPicker::attach(Forms\Components\FileUpload::make($key)->label($label)
                            ->image()->disk('public')->directory('site')->maxSize(12288)))->values()->all()))->values()->all(),
                ]),
                Forms\Components\Tabs\Tab::make('Services')->schema(collect(range(1, 5))->map(fn ($i) => Forms\Components\Fieldset::make("Service {$i} (photo: Photos tab)")->columns(3)->schema([
                    $t("service_{$i}_title", 'Name'),
                    Forms\Components\Textarea::make("service_{$i}_text")->label('Description')->rows(3)->columnSpan(2),
                ]))->all()),
                Forms\Components\Tabs\Tab::make('About')->columns(2)->schema([
                    $a('about_text', 'About us'),
                    Forms\Components\Fieldset::make('Our Commitment (home and About pages)')->columns(1)->columnSpanFull()->schema([
                        $t('commitment_title', 'Heading'),
                        Forms\Components\Textarea::make('commitment_text')->label('Text (a blank line starts a new paragraph)')->rows(6),
                        $t('commitment_closing', 'Closing line'),
                    ]),
                    $a('facilities_text', 'Facilities'),
                    Forms\Components\Textarea::make('facility_units')->label('Nursery units (one per line)')->rows(5)
                        ->helperText('Listed under "Our facilities", e.g. Kilimanjaro Greenhouse.'),
                    $t('facility_certification', 'Certification (optional)'),
                    Forms\Components\Fieldset::make('What we grow (About page, four boxes)')->columns(2)->columnSpanFull()->schema(collect(range(1, 4))->flatMap(fn ($i) => [
                        $t("about_focus_{$i}_title", "Box {$i} heading"),
                        Forms\Components\Textarea::make("about_focus_{$i}_text")->label("Box {$i} text")->rows(2),
                    ])->all()),
                ]),
                Forms\Components\Tabs\Tab::make('Quotes and tax')->columns(2)->schema([
                    Forms\Components\Toggle::make('commerce_vat_registered')->label('The nursery is VAT-registered')
                        ->helperText('Only then can staff switch "Include taxes" on a quote. Confirm with the accountant.')->columnSpanFull(),
                    $t('commerce_kra_pin', 'Nursery KRA PIN')->maxLength(20)->helperText('Printed on quotes and invoices.'),
                    Forms\Components\Select::make('commerce_default_tax_class')->label('Usual tax class for plants')
                        ->options(TaxClass::options())->placeholder('Zero-rated (default)')
                        ->helperText('Seedlings are likely zero-rated; the accountant to confirm.'),
                    Forms\Components\TextInput::make('commerce_quote_valid_days')->label('Quotes valid for (days)')->numeric()->minValue(1)->maxValue(90)->placeholder('7'),
                    Forms\Components\Textarea::make('commerce_quote_terms')->label('Terms printed on quotes')->rows(3)->columnSpanFull()
                        ->placeholder('Plants are reserved once the quote is paid.'),
                ]),
            ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $phones = collect($state['phones'] ?? [])
            ->map(fn ($p) => ['number' => trim((string) ($p['number'] ?? '')), 'label' => trim((string) ($p['label'] ?? '')) ?: null])
            ->filter(fn ($p) => $p['number'] !== '')->values()->all();
        $state['phones'] = json_encode($phones, JSON_UNESCAPED_UNICODE);
        $state['phone'] = $phones[0]['number'] ?? null; // main number, kept for anything that reads one
        $state['show_prices'] = ! empty($state['show_prices']) ? '1' : '0';
        $state['commerce_vat_registered'] = ! empty($state['commerce_vat_registered']) ? '1' : '0';
        foreach ($state as $key => $value) {
            Setting::put($key, $value);
        }
        Notification::make()->title('Settings saved')->success()->send();
    }

    protected function getFormActions(): array
    {
        return [Action::make('save')->label('Save')->submit('save')];
    }
}
