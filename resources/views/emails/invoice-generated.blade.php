<div style="font-family: Arial, sans-serif; color: #0f172a;">
    <h2>Invoice {{ $invoice->invoice_number }}</h2>
    <p>Your billing period is {{ $invoice->period_start?->format('d M Y') }} to {{ $invoice->period_end?->format('d M Y') }}.</p>
    <p>Sent emails: {{ number_format((int) $invoice->sent_emails) }}</p>
    <p>Rate per email: {{ $invoice->formatted_unit_rate }}</p>
    <p>Total amount: {{ $invoice->formatted_amount }}</p>
    <p>The PDF invoice is attached.</p>
</div>
