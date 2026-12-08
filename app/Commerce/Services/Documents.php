<?php

namespace App\Commerce\Services;

use App\Commerce\Models\Invoice;
use App\Commerce\Models\Quote;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** Quote and invoice PDFs, from the site's own views (commerce.views.*). */
class Documents
{
    public function __construct(private CommerceSettings $settings) {}

    public function quotePdf(Quote $quote): string
    {
        $quote->loadMissing('lines');

        return Pdf::loadView(config('commerce.views.quote_pdf', 'pdf.commerce.quote'), [
            'quote' => $quote,
            'settings' => $this->settings,
            'qr' => $quote->isPayable() ? self::qr($quote->payUrl()) : null,
        ])->setPaper('a4')->output();
    }

    public function invoicePdf(Invoice $invoice): string
    {
        return Pdf::loadView(config('commerce.views.invoice_pdf', 'pdf.commerce.invoice'), [
            'invoice' => $invoice,
            'settings' => $this->settings,
            'qr' => $invoice->etims_qr ? self::qr($invoice->etims_qr) : null,
        ])->setPaper('a4')->output();
    }

    public static function qr(string $data): string
    {
        return (new QRCode(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'scale' => 6,
            'outputBase64' => true,
            'quietzoneSize' => 1,
        ])))->render($data);
    }
}
