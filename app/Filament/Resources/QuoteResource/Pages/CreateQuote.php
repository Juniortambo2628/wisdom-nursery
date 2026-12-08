<?php

namespace App\Filament\Resources\QuoteResource\Pages;

use App\Commerce\Services\QuoteBuilder;
use App\Commerce\Services\Sequence;
use App\Filament\Resources\QuoteResource;
use Filament\Resources\Pages\CreateRecord;

class CreateQuote extends CreateRecord
{
    protected static string $resource = QuoteResource::class;

    protected static ?string $title = 'New quote';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['number' => Sequence::next('quote'), 'created_by' => auth()->id()];
    }

    protected function afterCreate(): void
    {
        app(QuoteBuilder::class)->recalculate($this->record);
    }

    protected function getRedirectUrl(): string
    {
        return QuoteResource::getUrl('edit', ['record' => $this->record]);
    }
}
