<div
    class="space-y-6"
    x-data="{
        confirmOpen: false,
        pending: null,
        openConfirm(packageDetails) {
            this.pending = packageDetails;
            this.confirmOpen = true;
        },
        confirmPurchase() {
            if (!this.pending) return;
            this.confirmOpen = false;
            $wire.buy(this.pending.credits);
        }
    }"
>
    @if (session('success'))
        <div class="rounded-[1.2rem] border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-semibold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-[1.2rem] border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-semibold text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    <div>
        <x-card eyebrow="Subscription" title="Buy email credits">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($packages as $package)
                    <div class="rounded-[1.4rem] border border-blue-100 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">{{ $package['label'] }} Pack</p>
                        <p class="mt-3 text-3xl font-bold text-slate-950">{{ number_format($package['credits']) }}</p>
                        <p class="mt-1 text-sm text-slate-500">email credits</p>

                        <div class="mt-5 space-y-2 border-t border-blue-50 pt-4 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-500">Base amount</span>
                                <span class="font-semibold text-slate-900">Rs {{ number_format($package['subtotal'], 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-500">GST 18%</span>
                                <span class="font-semibold text-slate-900">Rs {{ number_format($package['gst'], 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-blue-50 px-3 py-2">
                                <span class="font-semibold text-blue-700">Payable</span>
                                <span class="font-bold text-blue-900">Rs {{ number_format($package['total'], 2) }}</span>
                            </div>
                        </div>

                        <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            class="mt-5 inline-flex w-full cursor-not-allowed items-center justify-center rounded-full bg-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-500"
                        >
                            Buy credits
                        </button>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>

    <x-card>
        <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Transactions</p>
                <h3 class="mt-2 font-display text-xl font-bold text-slate-900">Credit transactions</h3>
            </div>
            <div class="rounded-[1.2rem] border border-blue-100 bg-blue-50 px-4 py-3 text-right">
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-blue-600">Current total credits</p>
                <p class="mt-1 text-2xl font-bold text-slate-950">{{ number_format((int) ($account?->credits ?? 0)) }}</p>
            </div>
        </div>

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
                    @forelse ($recentInvoices as $invoice)
                        @php
                            $item = $invoice->items->first();
                            $isAdmin = str_starts_with((string) $invoice->notes, 'Admin credit grant');
                            $isFree = str_starts_with((string) $invoice->notes, 'Admin free credit grant');
                        @endphp
                        <tr>
                            <td class="px-4 py-4 font-semibold text-slate-900">
                                {{ $invoice->invoice_number }}
                                <p class="mt-1 text-xs font-normal text-slate-500">{{ $invoice->created_at?->format('d M Y, h:i A') }}</p>
                                <p class="mt-1 text-xs font-normal text-slate-500">{{ str($invoice->status)->headline() }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ $item?->name ?? 'Credit entry' }}</td>
                            <td class="px-4 py-4 text-slate-600">Rs {{ number_format((float) $invoice->subtotal, 2) }}</td>
                            <td class="px-4 py-4 text-slate-600">Rs {{ number_format((float) $invoice->tax_amount, 2) }}</td>
                            <td class="px-4 py-4 font-semibold text-slate-900">Rs {{ number_format((float) $invoice->amount_due, 2) }}</td>
                            <td class="px-4 py-4">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $isFree ? 'bg-cyan-50 text-cyan-700' : ($isAdmin ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700') }}">
                                    {{ $isFree ? 'Free credit' : ($isAdmin ? 'Admin added' : 'Client bought') }}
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
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Confirm Purchase</p>
            <h3 class="mt-2 text-2xl font-bold text-slate-950">Buy email credits?</h3>
            <p class="mt-2 text-sm text-slate-500">Please confirm before adding credits to your account.</p>

            <div class="mt-5 space-y-3 rounded-[1.2rem] border border-blue-100 bg-blue-50/50 p-4 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-500">Credits</span>
                    <span class="font-semibold text-slate-950" x-text="pending?.creditsLabel"></span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-500">Base amount</span>
                    <span class="font-semibold text-slate-950" x-text="pending?.subtotal"></span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-500">GST</span>
                    <span class="font-semibold text-slate-950" x-text="pending?.gst"></span>
                </div>
                <div class="flex items-center justify-between gap-3 rounded-xl bg-white px-3 py-2">
                    <span class="font-semibold text-blue-700">Payable</span>
                    <span class="font-bold text-blue-900" x-text="pending?.total"></span>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" @click="confirmOpen = false" class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    No, cancel
                </button>
                <button type="button" @click="confirmPurchase" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                    Yes, buy credits
                </button>
            </div>
        </div>
    </div>
</div>
