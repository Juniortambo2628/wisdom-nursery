<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\HtmlString;
use Okjt\Kit\Payments\Mpesa\DarajaGateway;
use Okjt\Kit\Payments\Mpesa\Mpesa;
use Okjt\Kit\Payments\Mpesa\MpesaAccount;
use Okjt\Kit\Payments\Mpesa\MpesaException;
use Okjt\Kit\Payments\Mpesa\MpesaPayment;
use Okjt\Kit\Payments\Mpesa\MpesaSettings;
use Okjt\Kit\Switches\Switches;

/**
 * Self-service M-Pesa: the business pastes the details from its Daraja app,
 * the page tests them with Safaricom, and a KES 1 prompt proves the whole
 * loop. Secrets are stored encrypted (the kit's MpesaAccount) and never shown
 * again. Blank fields fall back to the server's .env.
 */
class MpesaSetup extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'M-Pesa setup';

    protected static string $view = 'filament.pages.site-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $row = MpesaAccount::forApp();
        $app = app(MpesaSettings::class)->app();
        $this->form->fill([
            'on' => Switches::on('mpesa'),
            'env' => $app['env'],
            'consumer_key' => $app['consumer_key'],
            'type' => ($row?->type ?: config('okjt.mpesa.type')) === 'till' ? 'till' : 'paybill',
            'shortcode' => $row?->shortcode ?: config('okjt.mpesa.shortcode'),
            'till_number' => $row?->till_number ?: config('okjt.mpesa.till_number'),
        ]);
    }

    public function form(Form $form): Form
    {
        $settings = app(MpesaSettings::class);
        $saved = fn (bool $set) => $set ? 'Saved. Leave empty to keep it.' : 'Not set yet.';

        return $form->statePath('data')->schema([
            Forms\Components\Section::make('How to get these details')->collapsible()->collapsed($settings->isConfigured())->schema([
                Forms\Components\Placeholder::make('guide')->hiddenLabel()->content(new HtmlString(
                    '<ol style="list-style:decimal;padding-left:1.25rem;line-height:1.7">'
                    .'<li>Sign in at <a href="https://developer.safaricom.co.ke" target="_blank" rel="noopener" style="text-decoration:underline">developer.safaricom.co.ke</a> (create a free account if you have none).</li>'
                    .'<li>Under <strong>My Apps</strong>, create an app with <strong>M-Pesa Express</strong> ticked. Copy its <strong>Consumer Key</strong> and <strong>Consumer Secret</strong> below.</li>'
                    .'<li>To test first, choose Sandbox and use Safaricom\'s test shortcode and passkey from the M-Pesa Express simulator.</li>'
                    .'<li>To take real money, use <strong>Go Live</strong> on the portal with your paybill or till. Safaricom approves it and sends the live passkey by email. Then switch to Live and enter the live details.</li>'
                    .'<li>Press <strong>Save and test</strong>, then send yourself a KES 1 prompt.</li></ol>'
                    .'<p style="margin-top:.5rem;opacity:.75">Payment results come back to '.e($settings->callbackUrl('…')).' automatically; there is nothing to register.</p>')),
            ]),
            Forms\Components\Section::make('Daraja details')->columns(2)->schema([
                Forms\Components\Toggle::make('on')->label('Take payments by M-Pesa (shop checkout and quotes)')->columnSpanFull(),
                Forms\Components\Select::make('env')->label('Mode')->options(['sandbox' => 'Sandbox (testing, no real money)', 'production' => 'Live (real payments)'])->required()->selectablePlaceholder(false),
                Forms\Components\Select::make('type')->label('Account type')->options(['paybill' => 'Paybill', 'till' => 'Till (Buy Goods)'])->required()->live()->selectablePlaceholder(false),
                Forms\Components\TextInput::make('consumer_key')->label('Consumer key')->maxLength(255)->autocomplete('off'),
                Forms\Components\TextInput::make('consumer_secret')->label('Consumer secret')->password()->revealable()->maxLength(255)->autocomplete('new-password')
                    ->helperText($saved(filled($settings->app()['consumer_secret']))),
                Forms\Components\TextInput::make('shortcode')->label(fn (Get $get) => $get('type') === 'till' ? 'Store number (shortcode)' : 'Paybill number')->numeric()->minLength(5)->maxLength(7),
                Forms\Components\TextInput::make('till_number')->label('Till number')->numeric()->minLength(5)->maxLength(8)
                    ->visible(fn (Get $get) => $get('type') === 'till')->required(fn (Get $get) => $get('type') === 'till'),
                Forms\Components\TextInput::make('passkey')->label('Passkey')->password()->revealable()->maxLength(255)->autocomplete('new-password')
                    ->helperText($saved(filled(MpesaAccount::forApp()?->passkey ?: config('okjt.mpesa.passkey')))),
                Forms\Components\Placeholder::make('last_test')->label('Last test prompt')->columnSpanFull()
                    ->content(function () {
                        $p = MpesaPayment::query()->where('account_reference', 'TEST')->latest('id')->first();

                        return $p ? ucfirst(str_replace('_', ' ', $p->status)).' · '.$p->created_at->diffForHumans().($p->result_desc ? ' · '.$p->result_desc : '').($p->mpesa_receipt ? ' · '.$p->mpesa_receipt : '') : 'None yet';
                    }),
            ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $row = MpesaAccount::forApp() ?? new MpesaAccount;
        if ($row->consumer_key) {
            DarajaGateway::forgetToken($row->consumer_key);
        }
        $row->fill([
            'env' => $state['env'],
            'type' => $state['type'],
            'consumer_key' => $state['consumer_key'] ?: null,
            'shortcode' => $state['shortcode'] ?: null,
            'till_number' => $state['type'] === 'till' ? ($state['till_number'] ?: null) : null,
        ]);
        foreach (['consumer_secret', 'passkey'] as $secret) {
            if (filled($state[$secret] ?? null)) {
                $row->{$secret} = trim($state[$secret]);
            }
        }
        $row->save();
        Switches::set('mpesa', (bool) $state['on'], auth()->id());
        app(MpesaSettings::class)->refresh();
        $this->data['consumer_secret'] = $this->data['passkey'] = null;

        [$ok, $message] = $this->testKeys();
        Notification::make()->title($ok ? 'Saved. Safaricom accepted the keys.' : 'Saved, but the test failed')->body($message)->{$ok ? 'success' : 'danger'}()->persistent()->send();
    }

    /** @return array{0: bool, 1: string} */
    private function testKeys(): array
    {
        $settings = app(MpesaSettings::class);
        $app = $settings->app();
        if (! $settings->hasKeys()) {
            return [false, 'Enter the consumer key and secret.'];
        }
        try {
            $response = Http::timeout(15)->withBasicAuth((string) $app['consumer_key'], (string) $app['consumer_secret'])
                ->get($settings->baseUrl().'/oauth/v1/generate', ['grant_type' => 'client_credentials']);
        } catch (\Throwable) {
            return [false, 'Could not reach Safaricom. Check the connection and try again.'];
        }
        if (! $response->successful() || ! $response->json('access_token')) {
            return [false, 'Safaricom refused the consumer key and secret for '.($app['env'] === 'production' ? 'Live' : 'Sandbox').' mode. Check they were copied in full, and that the mode matches the app.'];
        }
        if (! $settings->shortcode()) {
            return [true, 'Now add the '.(config('okjt.mpesa.type') === 'till' ? 'store number' : 'paybill number').' and passkey.'];
        }

        return [true, 'Send yourself a KES 1 prompt to check the paybill and passkey.'];
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')->label('Save and test')->submit('save'),
            Action::make('test_prompt')->label('Send me a KES 1 prompt')->color('gray')
                ->form([Forms\Components\TextInput::make('phone')->label('Your M-Pesa number')->tel()->required()->placeholder('0712 345 678')])
                ->modalDescription('A real prompt in Live mode: KES 1 goes to the paybill. The result appears here within a minute.')
                ->action(function (array $data) {
                    try {
                        $payment = app(Mpesa::class)->start($data['phone'], 1, 'TEST', 'Setup test');
                    } catch (MpesaException $e) {
                        Notification::make()->title('Prompt not sent')->body($e->getMessage())->danger()->persistent()->send();

                        return;
                    }
                    Notification::make()->title('Prompt sent')->body('Check the phone and enter the PIN. Reload this page in a minute to see the result under "Last test prompt".')->success()->send();
                }),
        ];
    }
}
