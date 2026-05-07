<?php

namespace App\Livewire\Admin;

use App\Models\Client;
use App\Models\Invoice;
use App\Traits\HasPagination;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Subscriptions | Eamil')]
class Subscriptions extends Component
{
    use HasPagination;

    public string $search = '';
    public string $sourceFilter = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingSourceFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $transactions = $this->baseCreditInvoiceQuery()
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $nestedQuery): void {
                    $nestedQuery
                        ->where('invoice_number', 'like', '%'.$this->search.'%')
                        ->orWhere('customer_name', 'like', '%'.$this->search.'%')
                        ->orWhere('customer_email', 'like', '%'.$this->search.'%')
                        ->orWhereHas('client', function (Builder $companyQuery): void {
                            $companyQuery
                                ->whereHas('account', function (Builder $accountQuery): void {
                                    $accountQuery
                                        ->where('name', 'like', '%'.$this->search.'%')
                                        ->orWhere('organization', 'like', '%'.$this->search.'%')
                                        ->orWhere('email', 'like', '%'.$this->search.'%');
                                });
                        });
                });
            })
            ->when($this->sourceFilter === 'client', fn (Builder $query) => $query->where('notes', 'like', 'Credit purchase%'))
            ->when($this->sourceFilter === 'admin', fn (Builder $query) => $query->where('notes', 'like', 'Admin credit grant%'))
            ->when($this->sourceFilter === 'free', fn (Builder $query) => $query->where('notes', 'like', 'Admin free credit grant%'))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.subscriptions', [
            'transactions' => $transactions,
            'summary' => $this->summary(),
        ]);
    }

    protected function baseCreditInvoiceQuery(): Builder
    {
        return Invoice::query()
            ->with(['items', 'client.account'])
            ->where(function (Builder $query): void {
                $query->where('notes', 'like', 'Credit purchase%')
                    ->orWhere('notes', 'like', 'Admin credit grant%')
                    ->orWhere('notes', 'like', 'Admin free credit grant%');
            });
    }

    protected function summary(): array
    {
        $creditInvoices = $this->baseCreditInvoiceQuery()->get();

        return [
            'transactions' => $creditInvoices->count(),
            'client_bought' => $creditInvoices->filter(fn (Invoice $invoice): bool => str_starts_with((string) $invoice->notes, 'Credit purchase'))->count(),
            'admin_added' => $creditInvoices->filter(fn (Invoice $invoice): bool => str_starts_with((string) $invoice->notes, 'Admin credit grant'))->count(),
            'free_added' => $creditInvoices->filter(fn (Invoice $invoice): bool => str_starts_with((string) $invoice->notes, 'Admin free credit grant'))->count(),
            'revenue' => round((float) $creditInvoices->sum(fn (Invoice $invoice): float => (float) $invoice->amount_due), 2),
            'credits' => Client::query()->sum('credits'),
        ];
    }
}
