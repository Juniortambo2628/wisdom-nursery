<?php

namespace App\Filament\Resources;

use App\Commerce\Models\PricePreset;
use App\Commerce\Models\Quote;
use App\Commerce\Models\QuoteStatus;
use App\Commerce\Services\QuoteBuilder;
use App\Commerce\Tax\TaxClass;
use App\Commerce\Tax\TaxEngine;
use App\Filament\Resources\QuoteResource\Pages;
use App\Models\Plant;
use App\Models\QuoteDelivery;
use App\Support\Phone;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Okjt\Kit\Payments\Mpesa\MpesaPayment;

/**
 * OKJT Commerce quotes: the quote builder (form) and the live order board
 * (table, refreshed every few seconds, with a tab per status).
 */
class QuoteResource extends Resource
{
    protected static ?string $model = Quote::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Orders';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Quotes and payments';

    protected static ?string $recordTitleAttribute = 'number';

    public static function getNavigationBadge(): ?string
    {
        $n = Quote::where('status', QuoteStatus::Paid)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Paid, waiting to be fulfilled';
    }

    public static function form(Form $form): Form
    {
        $editable = fn (?Quote $record) => ! $record || in_array($record->status, [QuoteStatus::Draft, QuoteStatus::Sent], true);

        return $form->disabled(fn (?Quote $record) => ! $editable($record))->schema([
            Forms\Components\Section::make('Customer')->columns(3)->collapsible()->schema([
                Forms\Components\TextInput::make('customer_name')->label('Name')->required()->maxLength(255),
                Forms\Components\TextInput::make('customer_phone')->label('Phone')->tel()->maxLength(20)
                    ->formatStateUsing(fn ($state) => $state ? Phone::display($state) : null)
                    ->dehydrateStateUsing(fn ($state) => $state ? (Phone::normalise($state) ?? $state) : null)
                    ->helperText('Gets the pay link by SMS.'),
                Forms\Components\TextInput::make('customer_email')->label('Email')->email()->maxLength(255)->helperText('Gets the quote PDF and invoice.'),
                Forms\Components\TextInput::make('customer_organisation')->label('Organisation')->maxLength(255),
                Forms\Components\TextInput::make('customer_kra_pin')->label('Customer KRA PIN')->maxLength(20)->helperText('For business buyers who need it on the invoice.'),
                Forms\Components\TextInput::make('location')->label('Deliver to')->maxLength(255),
            ]),

            Forms\Components\Section::make('Delivery details')->description('Given by the customer on the quote page after paying.')
                ->visible(fn (?Quote $record) => $record && QuoteDelivery::forQuote($record))
                ->schema([
                    Forms\Components\Placeholder::make('delivery')->hiddenLabel()->content(function (?Quote $record) {
                        $d = QuoteDelivery::forQuote($record);

                        return new HtmlString(implode('<br>', array_filter([
                            '<strong>'.e($d->summary()).'</strong>',
                            $d->place ? e($d->place) : null,
                            $d->mapUrl() ? '<a href="'.e($d->mapUrl()).'" target="_blank" rel="noopener" style="text-decoration:underline">Open the pin in Google Maps</a>' : null,
                            $d->notes ? 'Notes: '.nl2br(e($d->notes)) : null,
                            '<span style="opacity:.7">Updated '.e($d->updated_at->format('j M Y H:i')).'</span>',
                        ])));
                    }),
                ]),

            Forms\Components\Section::make('Items')->schema([
                Forms\Components\Repeater::make('lines')->relationship()->orderColumn('sort')->hiddenLabel()
                    ->columns(12)->live(debounce: 400)
                    ->addActionLabel('Add an item (or delivery)')
                    ->itemLabel(fn (array $state) => trim(($state['quantity'] ?? '').' × '.($state['description'] ?? '')))
                    ->collapsible()
                    ->schema([
                        Forms\Components\Hidden::make('sellable_type'),
                        Forms\Components\Hidden::make('code'),
                        Forms\Components\Select::make('sellable_id')->label('Plant')->columnSpan(4)
                            ->options(fn () => Plant::query()->orderBy('name')->get()->mapWithKeys(fn (Plant $p) => [$p->id => $p->name.($p->code ? " ({$p->code})" : '')]))
                            ->searchable()->placeholder('None (delivery or other item)')->live()
                            ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                $plant = $state ? Plant::find($state) : null;
                                $set('preset', null);
                                if (! $plant) {
                                    $set('sellable_type', null);
                                    $set('code', null);

                                    return;
                                }
                                $line = app(QuoteBuilder::class)->lineFor($plant, (int) ($get('quantity') ?: 1));
                                $set('sellable_type', $line['sellable_type']);
                                $set('code', $line['code']);
                                $set('description', $line['description']);
                                $set('unit', $line['unit']);
                                $set('unit_price', $line['unit_price'] / 100);
                                $set('tax_class', $line['tax_class']->value);
                            }),
                        Forms\Components\Select::make('preset')->label('Price option')->columnSpan(4)->dehydrated(false)->live()
                            ->options(function (Get $get) {
                                $plant = $get('sellable_id') ? Plant::with('pricePresets')->find($get('sellable_id')) : null;
                                if (! $plant) {
                                    return [];
                                }
                                $options = $plant->pricePresets->mapWithKeys(fn ($p) => [$p->id => $p->summary()])->all();
                                if ($plant->sellableUnitPrice()) {
                                    $options = ['usual' => 'Usual price: '.money($plant->sellableUnitPrice()).' '.$plant->sellableUnit()] + $options;
                                }

                                return $options;
                            })
                            ->placeholder(fn (Get $get) => $get('sellable_id') ? 'Pick a ready price, or type one' : 'Pick a plant first')
                            ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                $plant = $get('sellable_id') ? Plant::with('pricePresets')->find($get('sellable_id')) : null;
                                if (! $plant || ! $state) {
                                    return;
                                }
                                $price = $state === 'usual' ? $plant->sellableUnitPrice() : $plant->pricePresets->firstWhere('id', (int) $state)?->min_price;
                                $unit = $state === 'usual' ? $plant->sellableUnit() : $plant->pricePresets->firstWhere('id', (int) $state)?->unit;
                                if ($price !== null) {
                                    $set('unit_price', $price / 100);
                                }
                                if ($unit) {
                                    $set('unit', $unit);
                                }
                            }),
                        Forms\Components\Select::make('tax_class')->label('Tax')->columnSpan(4)
                            ->options(TaxClass::options())->default(fn () => app(TaxEngine::class)->defaultClass()->value)->required()->selectablePlaceholder(false),
                        Forms\Components\TextInput::make('description')->label('Description')->required()->maxLength(255)->columnSpan(5),
                        Forms\Components\TextInput::make('unit')->label('Unit')->maxLength(40)->placeholder('e.g. per tray')->columnSpan(2),
                        Forms\Components\TextInput::make('quantity')->label('Qty')->numeric()->minValue(1)->default(1)->required()->columnSpan(2),
                        Forms\Components\TextInput::make('unit_price')->label('Unit price')->prefix('KSh')->numeric()->minValue(0)->required()->columnSpan(3)
                            ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
                            ->dehydrateStateUsing(fn ($state) => (int) round((float) $state * 100))
                            ->helperText(function (Get $get) {
                                $preset = is_numeric($get('preset')) ? PricePreset::find((int) $get('preset')) : null;

                                return $preset?->isRange() ? 'Range '.money($preset->min_price).' to '.money($preset->max_price, false).'. Adjust within it.' : null;
                            }),
                    ]),
            ]),

            Forms\Components\Section::make('Totals')->columns(2)->schema([
                Forms\Components\Toggle::make('include_tax')->label('Include taxes')->live()
                    ->disabled(fn () => ! app(TaxEngine::class)->canCharge())
                    ->helperText(fn () => app(TaxEngine::class)->canCharge()
                        ? 'Adds VAT to standard-rated lines. Zero-rated lines show at 0%.'
                        : 'Off: the nursery is not marked VAT-registered (Site settings, Quotes and tax).'),
                Forms\Components\DatePicker::make('valid_until')->label('Valid until')->native(false)
                    ->helperText('Left empty, it is set when the quote is sent.'),
                Forms\Components\Placeholder::make('summary')->hiddenLabel()->columnSpanFull()
                    ->content(fn (Get $get) => self::summary((array) $get('lines'), (bool) $get('include_tax'))),
                Forms\Components\Textarea::make('notes')->label('Note to the customer')->rows(2)->columnSpanFull()
                    ->placeholder('e.g. Ready to collect from 15 January. Delivery within Machakos included.'),
                Forms\Components\Textarea::make('internal_notes')->label('Staff notes (not shown to the customer)')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    /** The live totals box under the items. Form prices are in shillings. */
    private static function summary(array $lines, bool $includeTax): HtmlString
    {
        $result = app(TaxEngine::class)->totals(collect($lines)->map(fn ($l) => [
            'quantity' => (int) ($l['quantity'] ?? 0),
            'unit_price' => (int) round((float) ($l['unit_price'] ?? 0) * 100),
            'tax_class' => $l['tax_class'] ?? null,
        ]), $includeTax);

        $rows = '<tr><td style="padding:4px 0">Subtotal</td><td style="text-align:right">'.e(money($result['subtotal'])).'</td></tr>';
        foreach ($result['breakdown'] as $t) {
            $rows .= '<tr><td style="padding:4px 0">'.e($t['label']).' on '.e(money($t['taxable'], false)).'</td><td style="text-align:right">'.e(money($t['tax'])).'</td></tr>';
        }
        if (! $result['breakdown']) {
            $rows .= '<tr><td colspan="2" style="padding:4px 0;opacity:.7">No VAT charged</td></tr>';
        }
        $rows .= '<tr><td style="padding:8px 0;font-weight:700;font-size:1.1em;border-top:1px solid rgba(0,0,0,.15)">Total</td><td style="text-align:right;font-weight:700;font-size:1.1em;border-top:1px solid rgba(0,0,0,.15)">'.e(money($result['total'])).'</td></tr>';

        return new HtmlString('<table style="width:100%;max-width:420px;margin-left:auto">'.$rows.'</table>');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->defaultSort('updated_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['invoice', 'payments']))
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Quote')->weight('bold')->searchable()
                    ->description(fn (Quote $q) => $q->created_at->format('j M, H:i')),
                Tables\Columns\TextColumn::make('customer_name')->label('Customer')->searchable()
                    ->description(fn (Quote $q) => trim(($q->customer_organisation ? $q->customer_organisation.' · ' : '').($q->customer_phone ? Phone::display($q->customer_phone) : ''))),
                Tables\Columns\TextColumn::make('total')->formatStateUsing(fn ($state) => money($state))->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (QuoteStatus $state) => $state->label())
                    ->color(fn (QuoteStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('progress')->label('Latest')->wrap()
                    ->state(fn (Quote $q) => self::progress($q))
                    ->color(fn (Quote $q) => $q->last_payment_error && $q->status === QuoteStatus::Sent ? 'danger' : null),
                Tables\Columns\TextColumn::make('valid_until')->label('Valid until')->date('j M')->placeholder('-')->toggleable(),
                Tables\Columns\TextColumn::make('invoice.number')->label('Invoice')->placeholder('-')->toggleable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Open'),
                Tables\Actions\Action::make('page')->label('Customer page')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')->iconButton()
                    ->url(fn (Quote $q) => $q->payUrl())->openUrlInNewTab()->visible(fn (Quote $q) => $q->status !== QuoteStatus::Draft),
                Tables\Actions\Action::make('fulfil')->label('Mark fulfilled')->icon('heroicon-o-truck')->color('success')->iconButton()
                    ->requiresConfirmation()->visible(fn (Quote $q) => $q->status === QuoteStatus::Paid)
                    ->action(fn (Quote $q) => $q->update(['status' => QuoteStatus::Fulfilled])),
            ])
            ->emptyStateHeading('No quotes yet')
            ->emptyStateDescription('Open a quote request and choose "Build quote", or start a new quote.');
    }

    /** One line on the board: what last happened. */
    public static function progress(Quote $q): string
    {
        $payment = $q->payments->first();

        return match (true) {
            $q->status === QuoteStatus::Fulfilled => 'Fulfilled',
            $q->status === QuoteStatus::Paid => 'Paid '.$q->paid_at?->format('j M, H:i').($q->invoice?->payment_reference ? ' · '.$q->invoice->payment_reference : ''),
            $q->status === QuoteStatus::Sent && $payment?->status === MpesaPayment::PENDING => 'M-Pesa prompt sent, waiting for PIN',
            $q->status === QuoteStatus::Sent && (bool) $q->last_payment_error => 'Payment failed: '.$q->last_payment_error,
            $q->status === QuoteStatus::Sent && (bool) $q->viewed_at => 'Opened by customer '.$q->viewed_at->diffForHumans(),
            $q->status === QuoteStatus::Sent => 'Sent '.$q->sent_at?->diffForHumans(),
            $q->status === QuoteStatus::Draft => 'Draft, not sent',
            default => $q->status->label(),
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuotes::route('/'),
            'create' => Pages\CreateQuote::route('/create'),
            'edit' => Pages\EditQuote::route('/{record}/edit'),
        ];
    }
}
