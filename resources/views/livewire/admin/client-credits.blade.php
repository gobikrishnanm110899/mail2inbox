<div class="space-y-6" x-data="{ confirmOpen: false }">
    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-700 shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Admin Credits</p>
            <h1 class="mt-2 text-3xl font-bold text-slate-950">Add credits to {{ $client->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $client->organization ?: $client->name }} | {{ $client->email }}</p>
        </div>
        <a href="{{ route('admin.clients') }}" class="rounded-full border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-50">
            Back to clients
        </a>
    </div>

    <section class="grid gap-4 md:grid-cols-3">
        <x-card title="{{ number_format((int) $client->credits) }}" description="Client account credit balance">Current Credits</x-card>
        <x-card title="{{ $client->plan?->name ?? 'No plan' }}" description="Assigned account plan">Plan</x-card>
        <x-card title="Account Level" description="Credits can be used across all client workspaces">Credit Scope</x-card>
    </section>

    <x-card title="Credit Packages" description="Choose a package or enter a manual credit amount and billing value.">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($packages as $package)
                <button type="button" wire:click="selectCreditPackage({{ $package['credits'] }})"
                    class="rounded-[1.4rem] border p-5 text-left shadow-sm transition {{ (int) $creditAmount === (int) $package['credits'] ? 'border-blue-400 bg-blue-50' : 'border-blue-100 bg-white hover:border-blue-300' }}">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">{{ $package['label'] }} Pack</p>
                    <p class="mt-3 text-3xl font-bold text-slate-950">{{ number_format($package['credits']) }}</p>
                    <p class="mt-1 text-sm text-slate-500">email credits</p>
                    <div class="mt-5 space-y-2 border-t border-blue-100 pt-4 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">Base amount</span>
                            <span class="font-semibold text-slate-900">Rs {{ number_format($package['subtotal'], 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">GST 18%</span>
                            <span class="font-semibold text-slate-900">Rs {{ number_format($package['gst'], 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-white px-3 py-2">
                            <span class="font-semibold text-blue-700">Total</span>
                            <span class="font-bold text-blue-900">Rs {{ number_format($package['total'], 2) }}</span>
                        </div>
                    </div>
                </button>
            @endforeach
        </div>

        <div class="mt-5 grid gap-4 rounded-[1.4rem] border border-blue-100 bg-blue-50/50 p-4 lg:grid-cols-[1fr_1fr_auto]">
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Credits</span>
                <input wire:model.live="creditAmount" type="number" min="1"
                    class="w-full rounded-[1.1rem] border border-blue-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-200">
                @error('creditAmount') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
            </label>
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Base amount</span>
                <input wire:model.live="creditSubtotal" type="number" min="0" step="0.01"
                    class="w-full rounded-[1.1rem] border border-blue-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-200">
                @error('creditSubtotal') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
            </label>
            <div class="flex items-end">
                <label class="inline-flex w-full items-center justify-center gap-2 rounded-[1.1rem] border border-blue-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
                    <input wire:model.live="creditIncludeGst" type="checkbox" class="rounded border-blue-300 text-blue-600 focus:ring-blue-200">
                    Add GST 18%
                </label>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-4 rounded-[1.2rem] border border-blue-100 bg-white px-4 py-3">
            <div class="grid gap-x-6 gap-y-1 text-sm text-slate-600 sm:grid-cols-3">
                <p>Subtotal: <span class="font-semibold text-slate-900">Rs {{ number_format($summary['subtotal'], 2) }}</span></p>
                <p>GST: <span class="font-semibold text-slate-900">Rs {{ number_format($summary['gst'], 2) }}</span></p>
                <p>Total: <span class="font-bold text-blue-900">Rs {{ number_format($summary['total'], 2) }}</span></p>
            </div>
            <button type="button" @click="confirmOpen = true" wire:loading.attr="disabled" wire:target="grantCredits"
                class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60">
                <span wire:loading.remove wire:target="grantCredits">Save credits</span>
                <span wire:loading wire:target="grantCredits">Saving</span>
            </button>
        </div>
    </x-card>

    <x-card title="Recent Credit Details" description="Credits bought by the client and credits added manually by admin.">
        <div class="overflow-hidden rounded-[1.2rem] border border-blue-100">
            <table class="min-w-full divide-y divide-blue-100 text-sm">
                <thead class="bg-blue-50 text-left text-xs font-semibold uppercase tracking-[0.18em] text-blue-700">
                    <tr>
                        <th class="px-4 py-3">Invoice</th>
                        <th class="px-4 py-3">Credits</th>
                        <th class="px-4 py-3">Subtotal</th>
                        <th class="px-4 py-3">GST</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Source</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 bg-white">
                    @forelse ($transactions as $invoice)
                        @php($item = $invoice->items->first())
                        <tr>
                            <td class="px-4 py-4 font-semibold text-slate-900">
                                {{ $invoice->invoice_number }}
                                <p class="mt-1 text-xs font-normal text-slate-500">{{ $invoice->created_at?->format('d M Y, h:i A') }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ $item?->name ?? 'Credit entry' }}</td>
                            <td class="px-4 py-4 text-slate-600">Rs {{ number_format((float) $invoice->subtotal, 2) }}</td>
                            <td class="px-4 py-4 text-slate-600">Rs {{ number_format((float) $invoice->tax_amount, 2) }}</td>
                            <td class="px-4 py-4 font-semibold text-slate-900">Rs {{ number_format((float) $invoice->amount_due, 2) }}</td>
                            <td class="px-4 py-4">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ str_starts_with((string) $invoice->notes, 'Admin') ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ str_starts_with((string) $invoice->notes, 'Admin') ? 'Admin added' : 'Client bought' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">No credit transactions yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <div x-cloak x-show="confirmOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 px-4 py-6">
        <div class="w-full max-w-md rounded-[1.5rem] border border-blue-100 bg-white p-6 shadow-2xl shadow-blue-950/20" @click.outside="confirmOpen = false">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Confirm Credits</p>
            <h3 class="mt-2 text-2xl font-bold text-slate-950">Add credits to {{ $client->name }}?</h3>
            <p class="mt-2 text-sm text-slate-500">Please confirm before updating this client account.</p>

            <div class="mt-5 space-y-3 rounded-[1.2rem] border border-blue-100 bg-blue-50/50 p-4 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-500">Credits</span>
                    <span class="font-semibold text-slate-950">{{ number_format((int) $creditAmount) }}</span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-500">Base amount</span>
                    <span class="font-semibold text-slate-950">Rs {{ number_format($summary['subtotal'], 2) }}</span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-500">GST</span>
                    <span class="font-semibold text-slate-950">Rs {{ number_format($summary['gst'], 2) }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 rounded-xl bg-white px-3 py-2">
                    <span class="font-semibold text-blue-700">Total</span>
                    <span class="font-bold text-blue-900">Rs {{ number_format($summary['total'], 2) }}</span>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" @click="confirmOpen = false" class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    No, cancel
                </button>
                <button type="button" @click="confirmOpen = false; $wire.grantCredits()" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                    Yes, save credits
                </button>
            </div>
        </div>
    </div>
</div>
