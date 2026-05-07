<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceWorkflowService
{
    public const GST_RATE = 18.0;

    public function calculate(array $items, float $taxRate = self::GST_RATE): array
    {
        $normalizedItems = collect($items)
            ->map(function (array $item): array {
                $quantity = max(1, (int) ($item['quantity'] ?? 1));
                $price = round((float) ($item['price'] ?? 0), 2);

                return [
                    'name' => trim((string) ($item['name'] ?? '')),
                    'quantity' => $quantity,
                    'price' => $price,
                    'line_total' => round($quantity * $price, 2),
                ];
            })
            ->filter(fn (array $item): bool => $item['name'] !== '')
            ->values()
            ->all();

        $subtotal = round((float) collect($normalizedItems)->sum('line_total'), 2);
        $taxAmount = round($subtotal * ($taxRate / 100), 2);
        $totalAmount = round($subtotal + $taxAmount, 2);

        return [
            'items' => $normalizedItems,
            'subtotal' => $subtotal,
            'tax_rate' => round($taxRate, 2),
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }

    public function createInvoice(Company $company, array $payload): Invoice
    {
        $calculation = $this->calculate($payload['items'] ?? [], (float) ($payload['tax_rate'] ?? self::GST_RATE));
        $customerName = trim((string) ($payload['customer_name'] ?? ''));
        $customerEmail = trim((string) ($payload['customer_email'] ?? ''));
        $dueDate = ! empty($payload['due_date']) ? Carbon::parse($payload['due_date'])->toDateString() : null;

        return DB::transaction(function () use ($company, $payload, $calculation, $customerName, $customerEmail, $dueDate): Invoice {
            $invoice = Invoice::query()->create([
                'client_id' => $company->id,
                'user_id' => null,
                'invoice_number' => $this->nextInvoiceNumber(),
                'customer_name' => $customerName,
                'customer_email' => $customerEmail,
                'subtotal' => $calculation['subtotal'],
                'tax_rate' => $calculation['tax_rate'],
                'tax_amount' => $calculation['tax_amount'],
                'total_amount' => $calculation['total_amount'],
                'amount' => $calculation['total_amount'],
                'status' => Invoice::STATUS_PENDING,
                'due_date' => $dueDate,
                'notes' => trim((string) ($payload['notes'] ?? '')),
                'billing_month' => now()->startOfMonth()->toDateString(),
                'period_start' => $dueDate ? Carbon::parse($dueDate)->startOfMonth()->toDateString() : now()->startOfMonth()->toDateString(),
                'period_end' => $dueDate ? Carbon::parse($dueDate)->endOfMonth()->toDateString() : now()->endOfMonth()->toDateString(),
            ]);

            $invoice->items()->createMany($calculation['items']);

            return $invoice->load(['items', 'payments', 'client']);
        });
    }

    public function payInvoice(Invoice $invoice, string $paymentMethod = 'simulation', ?string $notes = null): Payment
    {
        return DB::transaction(function () use ($invoice, $paymentMethod, $notes): Payment {
            if ($invoice->status === Invoice::STATUS_PAID && $invoice->payments()->exists()) {
                return $invoice->payments()->latest('paid_at')->firstOrFail();
            }

            $paidAt = now();

            $payment = $invoice->payments()->create([
                'client_id' => $invoice->client_id,
                'user_id' => $invoice->user_id,
                'payment_reference' => $this->nextPaymentReference(),
                'payment_method' => $paymentMethod,
                'amount' => $invoice->amount_due,
                'status' => Invoice::STATUS_PAID,
                'paid_at' => $paidAt,
                'notes' => $notes,
            ]);

            $invoice->forceFill([
                'status' => Invoice::STATUS_PAID,
                'paid_at' => $paidAt,
            ])->save();

            return $payment;
        });
    }

    protected function nextInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'INV-'.$year.'-';

        $lastInvoice = Invoice::query()
            ->where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $lastSequence = $lastInvoice ? (int) substr($lastInvoice, -4) : 0;

        return $prefix.str_pad((string) ($lastSequence + 1), 4, '0', STR_PAD_LEFT);
    }

    protected function nextPaymentReference(): string
    {
        return 'PAY-'.now()->format('YmdHis').'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
    }
}
