<?php

namespace App\Services;

use App\Mail\InvoiceGeneratedMail;
use App\Models\Company;
use App\Models\EmailLog;
use App\Models\Invoice;
use App\Models\Plan;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Mail;

class BillingService
{
    public const RATE_PER_EMAIL = 0.10;

    public function generateInvoice(Company $client, ?Plan $plan = null): Invoice
    {
        return $this->syncOpenInvoice($client, now(), $plan);
    }

    public function syncCurrentMonthlyInvoice(Company $client): ?Invoice
    {
        return $this->syncOpenInvoice($client, now(), $client->plan);
    }

    public function syncCurrentMonthlyInvoices(): int
    {
        $companies = Company::query()
            ->with('plan')
            ->whereNotNull('plan_id')
            ->get();

        return $this->syncMonthlyInvoices($companies);
    }

    public function syncMonthlyInvoices(iterable $companies, ?CarbonInterface $month = null): int
    {
        $count = 0;

        foreach ($companies as $company) {
            if ($this->syncOpenInvoice($company, $month ?? now(), $company->plan)) {
                $count++;
            }
        }

        return $count;
    }

    public function markInvoiceAsPaid(Invoice $invoice, ?CarbonInterface $paidAt = null): Invoice
    {
        $invoice->loadMissing('client.plan');
        $paidAt ??= now();
        $paymentDate = $paidAt->copy()->startOfDay();
        $periodEnd = $invoice->period_end?->copy() ?? $paymentDate->copy();

        if ($invoice->status !== 'paid') {
            if ($paymentDate->lt($periodEnd)) {
                $invoice->period_end = $paymentDate->toDateString();
                $invoice->sent_emails = $this->sentEmailsForPeriod(
                    $invoice->client,
                    $invoice->period_start->copy(),
                    $paymentDate
                );
                $invoice->amount = $this->calculateAmount($invoice->sent_emails, (float) $invoice->unit_rate);
            }

            $invoice->status = 'paid';
            $invoice->paid_at = $paidAt;
            $invoice->save();
        }

        if ($paymentDate->lt($periodEnd)) {
            $this->syncOpenInvoice($invoice->client, $paymentDate->copy()->addDay(), $invoice->client->plan);
        }

        return $invoice->fresh();
    }

    public function syncOpenInvoice(Company $client, CarbonInterface $referenceDate, ?Plan $plan = null): ?Invoice
    {
        $plan ??= $client->plan;

        if (! $plan) {
            return null;
        }

        $monthStart = $referenceDate->copy()->startOfMonth();
        $monthEnd = $referenceDate->copy()->endOfMonth();
        $latestPaid = $client->invoices()
            ->where('status', 'paid')
            ->whereDate('period_start', '>=', $monthStart->toDateString())
            ->whereDate('period_end', '<=', $monthEnd->toDateString())
            ->orderByDesc('period_end')
            ->first();

        if ($latestPaid && $latestPaid->paid_at && $latestPaid->period_end) {
            $paidDate = $latestPaid->paid_at->copy()->startOfDay();

            if ($paidDate->lt($latestPaid->period_end->copy())) {
                $latestPaid->period_end = $paidDate->toDateString();
                $latestPaid->sent_emails = $this->sentEmailsForPeriod(
                    $client,
                    $latestPaid->period_start->copy(),
                    $paidDate
                );
                $latestPaid->amount = $this->calculateAmount($latestPaid->sent_emails, (float) $latestPaid->unit_rate);
                $latestPaid->save();
                $latestPaid->refresh();
            }
        }

        $periodStart = $latestPaid?->period_end?->copy()->addDay() ?? $monthStart->copy();

        if ($periodStart->gt($monthEnd)) {
            return null;
        }

        $client->invoices()
            ->where('status', 'pending')
            ->whereDate('billing_month', $monthStart->toDateString())
            ->where(function ($query) use ($periodStart, $monthEnd): void {
                $query
                    ->whereNull('period_start')
                    ->orWhereNull('period_end')
                    ->orWhereDate('period_start', '!=', $periodStart->toDateString())
                    ->orWhereDate('period_end', '!=', $monthEnd->toDateString());
            })
            ->delete();

        $sentEmails = $this->sentEmailsForPeriod($client, $periodStart, $monthEnd);
        $invoice = $client->invoices()->firstOrNew([
            'status' => 'pending',
            'period_start' => $periodStart->toDateString(),
            'period_end' => $monthEnd->toDateString(),
        ]);

        if (! $invoice->exists) {
            $invoice->invoice_number = $this->nextInvoiceNumber($client, $monthStart);
        }

        $invoice->fill([
            'billing_month' => $monthStart->toDateString(),
            'amount' => $this->calculateAmount($sentEmails, self::RATE_PER_EMAIL),
            'period_start' => $periodStart->toDateString(),
            'period_end' => $monthEnd->toDateString(),
            'sent_emails' => $sentEmails,
            'plan_name' => $plan->name,
            'plan_price' => $plan->price ?? 0,
            'unit_rate' => self::RATE_PER_EMAIL,
            'due_date' => $monthEnd->copy()->addDays(7)->toDateString(),
        ]);

        if (! $invoice->exists) {
            $invoice->status = 'pending';
        }

        $invoice->save();
        $invoice->refresh();

        if ($invoice->wasRecentlyCreated) {
            $this->emailInvoice($invoice);
        }

        return $invoice;
    }

    protected function nextInvoiceNumber(Company $client, CarbonInterface $billingMonth): string
    {
        $sequence = $client->invoices()
            ->whereDate('billing_month', $billingMonth->toDateString())
            ->count() + 1;

        return sprintf('INV-%s-%04d-%02d', $billingMonth->format('Ym'), $client->id, $sequence);
    }

    protected function calculateAmount(int $sentEmails, float $rate): float
    {
        return round($sentEmails * $rate, 2);
    }

    protected function emailInvoice(Invoice $invoice): void
    {
        $invoice->loadMissing(['client.account']);
        $recipients = collect([
            $invoice->client?->company_email,
            $invoice->client?->email,
            $invoice->client?->account?->email,
        ])->filter()->unique()->values();

        if ($recipients->isEmpty()) {
            return;
        }

        foreach ($recipients as $recipient) {
            Mail::to($recipient)->send(new InvoiceGeneratedMail($invoice));
        }

        $invoice->forceFill([
            'emailed_at' => now(),
        ])->save();
    }

    protected function sentEmailsForPeriod(Company $client, CarbonInterface $periodStart, CarbonInterface $periodEnd): int
    {
        return EmailLog::query()
            ->whereHas('campaign', fn ($query) => $query->where('client_id', $client->id))
            ->where('status', EmailLog::STATUS_SENT)
            ->where(function ($query) use ($periodStart, $periodEnd): void {
                $query
                    ->whereBetween('sent_at', [$periodStart->copy()->startOfDay(), $periodEnd->copy()->endOfDay()])
                    ->orWhere(function ($fallback) use ($periodStart, $periodEnd): void {
                        $fallback
                            ->whereNull('sent_at')
                            ->whereBetween('created_at', [$periodStart->copy()->startOfDay(), $periodEnd->copy()->endOfDay()]);
                    });
            })
            ->count();
    }
}
