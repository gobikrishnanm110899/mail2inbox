<?php

namespace App\Livewire\Client;

use App\Models\Client;
use App\Models\Company;
use App\Models\Invoice;
use App\Services\InvoiceWorkflowService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Subscription | Eamil')]
class Subscription extends Component
{
    public const GST_RATE = 18.0;

    public static function creditPackages(): array
    {
        return collect([5000, 10000, 20000, 50000, 100000, 250000, 500000, 1000000])
            ->map(function (int $credits): array {
                $subtotal = round($credits * 0.10, 2);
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

    public function buy(int $credits, InvoiceWorkflowService $workflow): void
    {
        $package = collect($this->packages())->firstWhere('credits', $credits);

        if (! $package) {
            session()->flash('error', 'Select a valid credit package.');

            return;
        }

        $account = $this->account();
        $brand = $this->primaryBrand($account);

        DB::transaction(function () use ($account, $brand, $package, $workflow): void {
            $invoice = $workflow->createInvoice($brand, [
                'customer_name' => $account->organization ?: $account->name,
                'customer_email' => $account->email,
                'tax_rate' => self::GST_RATE,
                'items' => [[
                    'name' => number_format($package['credits']).' email credits',
                    'quantity' => 1,
                    'price' => $package['subtotal'],
                ]],
                'notes' => 'Credit purchase.',
            ]);

            $workflow->payInvoice($invoice, 'subscription_checkout', 'Paid from client subscription page.');

            $account->increment('credits', $package['credits']);
        });

        session()->flash('success', number_format($package['credits']).' credits added. Total paid: Rs '.number_format($package['total'], 2).'.');
    }

    public function render()
    {
        $account = $this->account();
        $brand = $this->primaryBrand($account);

        return view('livewire.client.subscription', [
            'account' => $account->fresh(),
            'brand' => $brand->fresh(),
            'packages' => $this->packages(),
            'recentInvoices' => $this->recentInvoices($account),
        ]);
    }

    protected function packages(): array
    {
        return self::creditPackages();
    }

    protected function recentInvoices(Client $account): Collection
    {
        return Invoice::query()
            ->with(['items', 'payments', 'client:id,name,client_id'])
            ->whereIn('client_id', $account->companyProfiles()->pluck('id'))
            ->where(function ($query): void {
                $query->where('notes', 'like', 'Credit purchase%')
                    ->orWhere('notes', 'like', 'Admin credit grant%')
                    ->orWhere('notes', 'like', 'Admin free credit grant%');
            })
            ->latest()
            ->get();
    }

    protected function primaryBrand(Client $account): Company
    {
        return $account->companyProfiles()
            ->orderBy('id')
            ->firstOrFail();
    }

    protected function account(): Client
    {
        return auth('client')->user();
    }
}
