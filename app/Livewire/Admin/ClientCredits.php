<?php

namespace App\Livewire\Admin;

use App\Models\Client;
use App\Models\Company;
use App\Models\Invoice;
use App\Services\InvoiceWorkflowService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Client Credits | Eamil')]
class ClientCredits extends Component
{
    public int $clientId;
    public int $creditAmount = 5000;
    public float $creditSubtotal = 500.0;
    public bool $creditIncludeGst = true;

    protected const CREDIT_RATE = 0.10;
    protected const GST_RATE = 18.0;

    public function mount(int $clientId): void
    {
        $this->clientId = $clientId;
    }

    public function selectCreditPackage(int $credits): void
    {
        $this->creditAmount = $credits;
        $this->creditSubtotal = round($credits * self::CREDIT_RATE, 2);
    }

    public function updatedCreditAmount(): void
    {
        $this->creditAmount = max(1, (int) $this->creditAmount);
        $this->creditSubtotal = round($this->creditAmount * self::CREDIT_RATE, 2);
    }

    public function grantCredits(InvoiceWorkflowService $workflow): void
    {
        $validated = $this->validate([
            'creditAmount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'creditSubtotal' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'creditIncludeGst' => ['boolean'],
        ]);

        $client = $this->client();
        $invoiceWorkspace = $client->companyProfiles()->orderBy('id')->first();

        if (! $invoiceWorkspace) {
            session()->flash('error', 'Create a workspace for this client before adding credits.');

            return;
        }

        $credits = (int) $validated['creditAmount'];
        $subtotal = round((float) $validated['creditSubtotal'], 2);
        $taxRate = $validated['creditIncludeGst'] ? self::GST_RATE : 0.0;

        DB::transaction(function () use ($client, $invoiceWorkspace, $credits, $subtotal, $taxRate, $workflow): void {
            $invoice = $workflow->createInvoice($invoiceWorkspace, [
                'customer_name' => $client->organization ?: $client->name,
                'customer_email' => $client->email,
                'tax_rate' => $taxRate,
                'items' => [[
                    'name' => number_format($credits).' email credits',
                    'quantity' => 1,
                    'price' => $subtotal,
                ]],
                'notes' => 'Admin credit grant.',
            ]);

            $workflow->payInvoice($invoice, 'admin_manual_credit', 'Credits added manually by admin.');

            $client->increment('credits', $credits);
        });

        session()->flash('success', 'Added '.number_format($credits).' credits to '.$client->name.'.');
    }

    public function render()
    {
        $client = $this->client()->load(['plan', 'companyProfiles' => fn ($query) => $query->orderBy('id')]);
        $companyIds = $client->companyProfiles->pluck('id');

        return view('livewire.admin.client-credits', [
            'client' => $client,
            'packages' => $this->creditPackages(),
            'summary' => $this->creditSummary(),
            'transactions' => $this->creditInvoices($companyIds),
        ]);
    }

    protected function client(): Client
    {
        return Client::query()->findOrFail($this->clientId);
    }

    protected function creditPackages(): array
    {
        return collect([5000, 10000, 15000, 20000])
            ->map(function (int $credits): array {
                $subtotal = round($credits * self::CREDIT_RATE, 2);
                $gst = round($subtotal * (self::GST_RATE / 100), 2);

                return [
                    'credits' => $credits,
                    'label' => number_format($credits / 1000).'K',
                    'subtotal' => $subtotal,
                    'gst' => $gst,
                    'total' => round($subtotal + $gst, 2),
                ];
            })
            ->all();
    }

    protected function creditSummary(): array
    {
        $subtotal = round((float) $this->creditSubtotal, 2);
        $gst = $this->creditIncludeGst ? round($subtotal * (self::GST_RATE / 100), 2) : 0.0;

        return [
            'subtotal' => $subtotal,
            'gst' => $gst,
            'total' => round($subtotal + $gst, 2),
        ];
    }

    protected function creditInvoices($companyIds)
    {
        return Invoice::query()
            ->with(['items', 'client.account'])
            ->whereIn('client_id', $companyIds)
            ->where(function ($query): void {
                $query->where('notes', 'like', 'Credit purchase%')
                    ->orWhere('notes', 'like', 'Admin credit grant%');
            })
            ->latest()
            ->take(20)
            ->get();
    }
}
