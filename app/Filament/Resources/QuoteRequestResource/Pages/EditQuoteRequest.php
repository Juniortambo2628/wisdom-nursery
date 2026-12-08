<?php

namespace App\Filament\Resources\QuoteRequestResource\Pages;

use App\Filament\Resources\QuoteRequestResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditQuoteRequest extends EditRecord
{
    protected static string $resource = QuoteRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [QuoteRequestResource::buildQuoteAction(Action::make('build_quote'))];
    }

    public function getTitle(): string
    {
        return 'Quote Q-'.$this->record->id;
    }
}
