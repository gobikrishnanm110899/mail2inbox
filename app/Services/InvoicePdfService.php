<?php

namespace App\Services;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InvoicePdfService
{
    public function render(Invoice $invoice): string
    {
        return Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice->loadMissing(['client.account', 'items', 'payments']),
        ])->output();
    }

    public function download(Invoice $invoice): mixed
    {
        return Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice->loadMissing(['client.account', 'items', 'payments']),
        ])->download($invoice->invoice_number.'.pdf');
    }
}
