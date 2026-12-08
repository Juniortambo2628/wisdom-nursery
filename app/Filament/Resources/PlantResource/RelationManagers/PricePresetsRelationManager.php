<?php

namespace App\Filament\Resources\PlantResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Ready prices for quotes: fixed or a range, optionally from a quantity. Staff pick one per quote line. */
class PricePresetsRelationManager extends RelationManager
{
    protected static string $relationship = 'pricePresets';

    protected static ?string $title = 'Quote prices';

    public function form(Form $form): Form
    {
        $kes = fn (string $name, string $label) => Forms\Components\TextInput::make($name)->label($label)->numeric()->minValue(0)->prefix('KSh')
            ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
            ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? null : (int) round((float) $state * 100));

        return $form->columns(2)->schema([
            Forms\Components\TextInput::make('label')->required()->maxLength(80)->placeholder('e.g. Seedling, 1,000 or more'),
            Forms\Components\TextInput::make('unit')->maxLength(40)->placeholder('e.g. per seedling'),
            $kes('min_price', 'Price (or lowest)')->required(),
            $kes('max_price', 'Highest (for a range)')->helperText('Leave empty for a fixed price.'),
            Forms\Components\TextInput::make('min_qty')->label('From quantity')->numeric()->minValue(1)
                ->helperText('Used as the starting price when a quote reaches this quantity.'),
            Forms\Components\TextInput::make('sort')->numeric()->default(0),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Starting prices staff can pick when pricing a quote. The plant\'s usual price is always offered too.')
            ->reorderable('sort')
            ->columns([
                Tables\Columns\TextColumn::make('label'),
                Tables\Columns\TextColumn::make('price')->state(fn ($record) => money($record->min_price).($record->isRange() ? ' to '.money($record->max_price, false) : '')),
                Tables\Columns\TextColumn::make('unit')->placeholder('-'),
                Tables\Columns\TextColumn::make('min_qty')->label('From qty')->numeric()->placeholder('-'),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()->label('Add a price')])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
