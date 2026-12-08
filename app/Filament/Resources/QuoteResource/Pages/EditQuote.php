<?php

namespace App\Filament\Resources\QuoteResource\Pages;

use App\Commerce\Models\Quote;
use App\Commerce\Models\QuoteStatus;
use App\Commerce\Services\Documents;
use App\Commerce\Services\QuoteBuilder;
use App\Commerce\Services\QuotePayments;
use App\Commerce\Services\QuoteSender;
use App\Filament\Resources\QuoteResource;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use InvalidArgumentException;

/** The quote builder, with the one step that needs a person: checking prices and pressing Send. */
class EditQuote extends EditRecord
{
    protected static string $resource = QuoteResource::class;

    public function getTitle(): string
    {
        return 'Quote '.$this->record->number;
    }

    public function getSubheading(): ?string
    {
        return $this->record->status->label().' · '.QuoteResource::progress($this->record->loadMissing('payments', 'invoice'));
    }

    protected function afterSave(): void
    {
        app(QuoteBuilder::class)->recalculate($this->record);
    }

    protected function getHeaderActions(): array
    {
        /** @var Quote $quote */
        $quote = $this->record;

        return [
            Actions\Action::make('send')
                ->label($quote->status === QuoteStatus::Sent ? 'Save and send again' : 'Save and send')
                ->icon('heroicon-o-paper-airplane')->color('primary')
                ->visible(fn () => in_array($this->record->status, [QuoteStatus::Draft, QuoteStatus::Sent], true))
                ->requiresConfirmation()
                ->modalDescription(fn () => 'The customer gets the quote '.collect([$this->record->customer_email ? 'by email (with the PDF)' : null, $this->record->customer_phone ? 'by SMS (with the pay link)' : null])->filter()->implode(' and ').'.')
                ->action(function () {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    try {
                        app(QuoteSender::class)->send($this->record->refresh());
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();

                        return;
                    }
                    Notification::make()->title('Quote sent')->body('It appears on the board as "Awaiting payment".')->success()->send();
                    $this->redirect(QuoteResource::getUrl('index'));
                }),
            Actions\Action::make('pdf')->label('Download PDF')->icon('heroicon-o-document')->color('gray')
                ->action(fn () => response()->streamDownload(
                    fn () => print (app(Documents::class)->quotePdf($this->record->refresh())),
                    $this->record->number.'.pdf', ['Content-Type' => 'application/pdf'])),
            Actions\Action::make('page')->label('Customer page')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                ->visible(fn () => $this->record->status !== QuoteStatus::Draft)
                ->url(fn () => $this->record->payUrl())->openUrlInNewTab(),
            Actions\ActionGroup::make([
                Actions\Action::make('record_payment')->label('Record payment')->icon('heroicon-o-banknotes')
                    ->visible(fn () => in_array($this->record->status, [QuoteStatus::Sent, QuoteStatus::Expired], true))
                    ->modalDescription('For a payment made straight to the paybill. Check the code in the M-Pesa statement first. The invoice goes out at once.')
                    ->form([
                        Forms\Components\TextInput::make('code')->label('M-Pesa code')->required()->regex('/^[A-Za-z0-9]{10}$/')
                            ->validationMessages(['regex' => 'An M-Pesa code is 10 letters and numbers.']),
                        Forms\Components\TextInput::make('amount')->label('Amount received (KSh)')->numeric()->required()
                            ->default(fn () => $this->record->payableAmount()),
                    ])
                    ->action(function (array $data) {
                        app(QuotePayments::class)->markPaid($this->record, (int) $data['amount'], 'mpesa_manual', strtoupper($data['code']));
                        Notification::make()->title('Payment recorded, invoice sent')->success()->send();
                        $this->redirect(QuoteResource::getUrl('edit', ['record' => $this->record]));
                    }),
                Actions\Action::make('fulfil')->label('Mark fulfilled')->icon('heroicon-o-truck')
                    ->visible(fn () => $this->record->status === QuoteStatus::Paid)->requiresConfirmation()
                    ->action(fn () => $this->record->update(['status' => QuoteStatus::Fulfilled])),
                Actions\Action::make('invoice')->label('Invoice PDF')->icon('heroicon-o-document-check')
                    ->visible(fn () => (bool) $this->record->invoice)
                    ->url(fn () => route('commerce.pay.invoice', $this->record->pay_token))->openUrlInNewTab(),
                Actions\Action::make('duplicate')->label('Copy as a new quote')->icon('heroicon-o-document-duplicate')
                    ->action(function () {
                        $copy = app(QuoteBuilder::class)->duplicate($this->record, auth()->id());
                        $this->redirect(QuoteResource::getUrl('edit', ['record' => $copy]));
                    }),
                Actions\Action::make('cancel')->label('Cancel quote')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn () => in_array($this->record->status, [QuoteStatus::Draft, QuoteStatus::Sent], true))->requiresConfirmation()
                    ->modalDescription('The pay link stops working.')
                    ->action(fn () => $this->record->update(['status' => QuoteStatus::Cancelled])),
            ])->label('More')->icon('heroicon-m-ellipsis-vertical')->color('gray')->button(),
        ];
    }

    protected function getSaveFormAction(): Actions\Action
    {
        return parent::getSaveFormAction()->label(fn () => $this->record->status === QuoteStatus::Sent ? 'Save (not sent yet)' : 'Save draft')
            ->visible(fn () => in_array($this->record->status, [QuoteStatus::Draft, QuoteStatus::Sent], true));
    }

    protected function getCancelFormAction(): Actions\Action
    {
        return parent::getCancelFormAction()->label('Back to the board');
    }
}
