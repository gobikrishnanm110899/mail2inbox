<div class="space-y-6">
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

    <x-card title="Pending Sender Emails">
        <div class="grid gap-4 lg:grid-cols-[1fr_12rem_12rem] lg:items-end">
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Search</span>
                <input wire:model.live="search" type="text" placeholder="Client, brand, domain, or from email"
                    class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
            </label>

            <div class="rounded-[1.2rem] border border-amber-200 bg-amber-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-amber-700">Pending Approval</p>
                <p class="mt-1 text-2xl font-bold text-slate-950">{{ number_format($pendingCount) }}</p>
            </div>

            <div class="rounded-[1.2rem] border border-orange-200 bg-orange-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-orange-700">Unverified</p>
                <p class="mt-1 text-2xl font-bold text-slate-950">{{ number_format($pendingVerificationCount) }}</p>
            </div>
        </div>
    </x-card>

    <div class="space-y-4 lg:hidden">
        @forelse ($pendingEmails as $fromEmail)
            @php
                $brand = $fromEmail->brand;
                $client = $brand?->account;
                $domain = $brand?->mailSetting?->domain_name ?: '-';
                $brandName = $brand?->company_name ?: $brand?->name ?: '-';
                $clientName = $client?->company_name ?: $client?->name ?: '-';
            @endphp

            <div class="rounded-[1.4rem] border border-blue-100 bg-white/90 px-4 py-4 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-slate-950">{{ $fromEmail->from_address }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $clientName }} | {{ $brandName }}</p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <span class="inline-flex rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-100">Pending Approval</span>
                        @if ($fromEmail->is_verified)
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100">
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                Verified
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 ring-1 ring-orange-100">
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                Not Verified
                            </span>
                        @endif
                    </div>
                </div>

                <div class="mt-4 grid gap-3 text-sm text-slate-600 sm:grid-cols-2">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Client</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $clientName }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $client?->email ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Brand & Domain</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $brandName }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $domain }}</p>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2 text-sm font-semibold">
                    <button wire:click="approveEmail({{ $fromEmail->id }})" data-confirm="Approve this sender email?" type="button"
                        class="inline-flex rounded-full border border-emerald-200 bg-emerald-600 px-4 py-2 text-white transition hover:bg-emerald-700">
                        Approve email
                    </button>
                    @unless ($fromEmail->is_verified)
                        <button wire:click="resendVerification({{ $fromEmail->id }})" wire:loading.attr="disabled" type="button"
                            class="inline-flex items-center gap-1 rounded-full border border-orange-200 bg-white px-4 py-2 text-orange-700 transition hover:border-orange-300 hover:bg-orange-50">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>
                            Resend Verification
                        </button>
                    @endunless
                    @if ($client && $brand)
                        <a href="{{ route('admin.clients.show', ['clientId' => $client->id, 'section' => 'brand', 'company' => $brand->id]) }}"
                            class="inline-flex rounded-full border border-blue-200 bg-white px-4 py-2 text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                            Open brand
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-8 text-center text-sm text-slate-500">
                No pending sender emails found.
            </div>
        @endforelse
    </div>

    <div class="hidden lg:block">
        <x-table>
            <table class="min-w-full divide-y divide-blue-100 text-sm">
                <thead class="bg-blue-50/80 text-left text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Client</th>
                        <th class="px-4 py-3 font-semibold">Brand</th>
                        <th class="px-4 py-3 font-semibold">Domain</th>
                        <th class="px-4 py-3 font-semibold">From Email</th>
                        <th class="px-4 py-3 font-semibold">Verification</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                    @forelse ($pendingEmails as $fromEmail)
                        @php
                            $brand = $fromEmail->brand;
                            $client = $brand?->account;
                            $domain = $brand?->mailSetting?->domain_name ?: '-';
                            $brandName = $brand?->company_name ?: $brand?->name ?: '-';
                            $clientName = $client?->company_name ?: $client?->name ?: '-';
                        @endphp

                        <tr>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-900">{{ $clientName }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $client?->email ?: '-' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $client?->organization ?: '-' }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-900">{{ $brandName }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $brand?->email ?: '-' }}</p>
                            </td>
                            <td class="px-4 py-4 font-semibold text-slate-700">{{ $domain }}</td>
                            <td class="px-4 py-4">
                                <p class="break-all font-semibold text-slate-950">{{ $fromEmail->from_address }}</p>
                            </td>
                            <td class="px-4 py-4">
                                @if ($fromEmail->is_verified)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100">
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        Verified
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 ring-1 ring-orange-100">
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        Not Verified
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-100">Pending Approval</span>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-2 text-xs font-semibold">
                                    <button wire:click="approveEmail({{ $fromEmail->id }})" data-confirm="Approve this sender email?" type="button"
                                        class="inline-flex rounded-full border border-emerald-200 bg-emerald-600 px-3 py-2 text-white transition hover:bg-emerald-700">
                                        Approve email
                                    </button>
                                    @unless ($fromEmail->is_verified)
                                        <button wire:click="resendVerification({{ $fromEmail->id }})" wire:loading.attr="disabled" type="button"
                                            class="inline-flex items-center gap-1 rounded-full border border-orange-200 bg-white px-3 py-2 text-orange-700 transition hover:border-orange-300 hover:bg-orange-50">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>
                                            Resend
                                        </button>
                                    @endunless
                                    @if ($client && $brand)
                                        <a href="{{ route('admin.clients.show', ['clientId' => $client->id, 'section' => 'brand', 'company' => $brand->id]) }}"
                                            class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                            Open brand
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">No pending sender emails found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-table>
    </div>

    <div class="mt-4">
        {{ $pendingEmails->links() }}
    </div>
</div>
