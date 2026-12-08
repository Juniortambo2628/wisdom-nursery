<?php

namespace App\Filament\Resources\QuoteResource\Pages;

use App\Commerce\Models\Quote;
use App\Commerce\Models\QuoteStatus;
use App\Filament\Resources\QuoteResource;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;

/** The order board: every quote by status, refreshed every few seconds. */
class ListQuotes extends ListRecords
{
    protected static string $resource = QuoteResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('New quote')];
    }

    public function getTabs(): array
    {
        $tab = fn (string $label, array $statuses) => Tab::make($label)
            ->modifyQueryUsing(fn ($query) => $query->whereIn('status', array_map(fn ($s) => $s->value, $statuses)))
            ->badge(fn () => Quote::whereIn('status', array_map(fn ($s) => $s->value, $statuses))->count() ?: null);

        return [
            'active' => $tab('Open', [QuoteStatus::Draft, QuoteStatus::Sent, QuoteStatus::Paid]),
            'draft' => $tab('Drafts', [QuoteStatus::Draft]),
            'sent' => $tab('Awaiting payment', [QuoteStatus::Sent]),
            'paid' => $tab('Paid, to fulfil', [QuoteStatus::Paid]),
            'fulfilled' => $tab('Fulfilled', [QuoteStatus::Fulfilled]),
            'closed' => $tab('Expired or cancelled', [QuoteStatus::Expired, QuoteStatus::Cancelled]),
            'all' => Tab::make('All'),
        ];
    }
}
