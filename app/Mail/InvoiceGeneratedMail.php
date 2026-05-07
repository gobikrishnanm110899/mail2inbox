<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Services\InvoicePdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InvoiceGeneratedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Invoice $invoice,
    ) {
    }

    public function build(): static
    {
        $invoice = $this->invoice->fresh('client.account');
        $pdf = app(InvoicePdfService::class)->render($invoice);

        return $this
            ->subject('Invoice '.$invoice->invoice_number.' - '.$invoice->billing_label)
            ->view('emails.invoice-generated', ['invoice' => $invoice])
            ->attachData(
                $pdf,
                $invoice->invoice_number.'.pdf',
                ['mime' => 'application/pdf']
            );
    }
}
