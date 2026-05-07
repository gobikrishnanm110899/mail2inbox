<div class="space-y-6">
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Subscriptions</p>
        <h1 class="mt-2 text-3xl font-bold text-slate-950">Credit Purchase Ledger</h1>
    </div>

    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        <x-card title="{{ number_format($summary['transactions']) }}">Transactions</x-card>
        <x-card title="{{ number_format($summary['client_bought']) }}">Client Bought</x-card>
        <x-card title="{{ number_format($summary['admin_added']) }}">Admin Added</x-card>
        <x-card title="{{ number_format($summary['free_added']) }}">Free Credits</x-card>
        <x-card title="Rs {{ number_format($summary['revenue'], 2) }}">Total Billing</x-card>
    </section>

    <section class="grid gap-4 md:grid-cols-2">
        <x-card title="{{ number_format($summary['credits']) }}">Current Credit Pool</x-card>
        <x-card title="Account Level">Credit Scope</x-card>
    </section>

    <x-card title="Credit Filters">
        <div class="grid gap-4 xl:grid-cols-[1.4fr_0.8fr]">
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Search</span>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Invoice, client, organization, or email"
                    class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
            </label>
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Source</span>
                <select wire:model.live="sourceFilter"
                    class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                    <option value="">All sources</option>
                    <option value="client">Client bought</option>
                    <option value="admin">Admin added</option>
                    <option value="free">Free credit</option>
                </select>
            </label>
        </div>
    </x-card>

    <x-table>
        <table class="min-w-full divide-y divide-blue-100 text-sm">
            <thead class="bg-blue-50/80 text-left text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-semibold">Invoice</th>
                    <th class="px-4 py-3 font-semibold">Client</th>
                    <th class="px-4 py-3 font-semibold">Credits</th>
                    <th class="px-4 py-3 font-semibold">Billing</th>
                    <th class="px-4 py-3 font-semibold">Source</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                @forelse ($transactions as $invoice)
                    @php
                        $item = $invoice->items->first();
                        $workspace = $invoice->client;
                        $account = $workspace?->account;
                        $isAdmin = str_starts_with((string) $invoice->notes, 'Admin credit grant');
                        $isFree = str_starts_with((string) $invoice->notes, 'Admin free credit grant');
                    @endphp
                    <tr>
                        <td class="px-4 py-4">
                            <p class="font-semibold text-slate-900">{{ $invoice->invoice_number }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $invoice->created_at?->format('d M Y, h:i A') }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ str($invoice->status)->headline() }}</p>
                        </td>
                        <td class="px-4 py-4">
                            <p class="font-semibold text-slate-900">{{ $account?->organization ?: $account?->name ?: $invoice->customer_name }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $account?->email ?: $invoice->customer_email }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ number_format((int) ($account?->credits ?? 0)) }} current credits</p>
                        </td>
                        <td class="px-4 py-4">
                            <p class="font-semibold text-slate-900">{{ $item?->name ?? 'Credit entry' }}</p>
                            <p class="mt-1 text-xs text-slate-500">Qty {{ number_format((int) ($item?->quantity ?? 1)) }}</p>
                        </td>
                        <td class="px-4 py-4 text-slate-600">
                            <p>Subtotal: <span class="font-semibold text-slate-900">Rs {{ number_format((float) $invoice->subtotal, 2) }}</span></p>
                            <p class="mt-1">GST: <span class="font-semibold text-slate-900">Rs {{ number_format((float) $invoice->tax_amount, 2) }}</span></p>
                            <p class="mt-1">Total: <span class="font-bold text-blue-900">Rs {{ number_format((float) $invoice->amount_due, 2) }}</span></p>
                        </td>
                        <td class="px-4 py-4">
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $isFree ? 'bg-cyan-50 text-cyan-700' : ($isAdmin ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700') }}">
                                {{ $isFree ? 'Free credit' : ($isAdmin ? 'Admin added' : 'Client bought') }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">No credit transactions found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-table>

    <div>{{ $transactions->links() }}</div>
</div>
