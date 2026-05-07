<div class="space-y-7" x-data="{ confirmBrandSave: false }">
    @if (session('success'))
        <div class="rounded-[1.5rem] border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700 shadow-sm">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="rounded-[1.5rem] border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-700 shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    <section class="rounded-[1.8rem] border border-blue-100 bg-white p-6 shadow-lg shadow-blue-100/40">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.32em] text-blue-600">Brands</p>
                <h2 class="mt-3 font-display text-3xl font-bold text-slate-950">
                    {{ $mode === 'create' ? 'New Brand' : ($mode === 'edit' ? 'Edit Brand' : ($mode === 'show' ? ($selectedBrand?->company_name ?? 'Brand Details') : 'Brand Workspaces')) }}
                </h2>
                @if ($mode === 'create' || $mode === 'edit')
                    <p class="mt-2 text-sm text-slate-500">New and changed sender emails stay pending until admin approves the brand and each sender email.</p>
                @endif
            </div>
            <div class="flex flex-wrap gap-3">
                @if ($mode !== 'index')
                    <x-button :href="route('client.brands')" variant="secondary">Back to brands</x-button>
                @endif
                @if ($mode !== 'create')
                    <x-button :href="route('client.brands.create')">Create brand</x-button>
                @endif
            </div>
        </div>
    </section>

    @if ($mode === 'create' || $mode === 'edit')
        <x-card eyebrow="{{ $mode === 'edit' ? 'Edit' : 'Create' }}" title="{{ $mode === 'edit' ? ($selectedBrand?->company_name ?? 'Edit Brand') : 'New Brand' }}">
            <form @submit.prevent="confirmBrandSave = true" class="space-y-5">
                <div class="rounded-[1.25rem] border border-blue-100 bg-white p-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Brand Profile</p>
                    <div class="mt-4 space-y-5">
                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <label class="text-sm font-medium text-slate-700">Brand Name</label>
                                <input wire:model.live="brand_name" type="text" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                                @error('brand_name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="text-sm font-medium text-slate-700">Domain Name</label>
                                <input wire:model.live="domain_name" type="text" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60" placeholder="example.com">
                                @error('domain_name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="space-y-3">
                            <label class="text-sm font-medium text-slate-700">From Emails</label>

                            @foreach ($from_email_names as $index => $value)
                                <div class="flex items-center gap-3">
                                    <div class="flex-1">
                                        <div class="flex items-center rounded-2xl border border-blue-200 bg-blue-50/60 px-4">
                                            <input wire:model.live="from_email_names.{{ $index }}" type="text" class="w-full border-0 bg-transparent px-0 py-3 outline-none focus:ring-0" placeholder="support">
                                            @if (filled($domain_name))
                                                <span class="shrink-0 text-sm text-slate-500">&#64;{{ trim($domain_name) }}</span>
                                            @endif
                                        </div>
                                        @error('from_email_names.'.$index) <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                    <button wire:click.prevent="removeFromEmail({{ $index }})" type="button" class="inline-flex rounded-full border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-600 transition hover:border-rose-400 hover:text-rose-700">Remove</button>
                                </div>
                            @endforeach

                            <div class="flex justify-end border-t border-blue-50 pt-3">
                                <button wire:click.prevent="addFromEmail" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">Add email</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-button type="submit">{{ $mode === 'edit' ? 'Save brand' : 'Create brand' }}</x-button>
                    @if ($mode === 'edit' && $selectedBrand)
                        <x-button :href="route('client.brands.show', ['brand' => $selectedBrand->id])" variant="secondary">Cancel</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <div x-cloak x-show="confirmBrandSave" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 px-4 py-6">
            <div class="w-full max-w-md rounded-[1.5rem] border border-blue-100 bg-white p-6 shadow-2xl shadow-blue-950/20" @click.outside="confirmBrandSave = false">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Confirm Brand</p>
                <h3 class="mt-2 text-2xl font-bold text-slate-950">{{ $mode === 'edit' ? 'Save brand changes?' : 'Create this brand?' }}</h3>
                <p class="mt-2 text-sm text-slate-500">Sender emails will stay pending until admin approval. Verification emails will be sent to each sender address.</p>

                <div class="mt-5 space-y-3 rounded-[1.2rem] border border-blue-100 bg-blue-50/50 p-4 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500">Brand</span>
                        <span class="font-semibold text-slate-950">{{ $brand_name ?: '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500">Domain</span>
                        <span class="font-semibold text-slate-950">{{ $domain_name ?: '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500">Sender emails</span>
                        <span class="font-semibold text-slate-950">{{ number_format(count($from_email_names)) }}</span>
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" @click="confirmBrandSave = false" class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        No, cancel
                    </button>
                    <button type="button" @click="confirmBrandSave = false; $wire.{{ $mode === 'edit' ? 'updateBrand' : 'createBrand' }}()" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                        {{ $mode === 'edit' ? 'Yes, save brand' : 'Yes, create brand' }}
                    </button>
                </div>
            </div>
        </div>
    @elseif ($mode === 'show')
        <x-card eyebrow="Details" title="{{ $selectedBrand?->company_name ?? 'Brand Details' }}">
            <div class="mb-5 flex flex-wrap gap-2">
                <span class="inline-flex rounded-full px-4 py-2 text-sm font-semibold {{ $selectedBrand->is_approved ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-100' }}">
                    {{ $selectedBrand->is_approved ? 'Brand Approved' : 'Brand Pending Approval' }}
                </span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-[1.2rem] border border-blue-100 bg-blue-50/60 px-4 py-3">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-blue-600">Primary From Email</p>
                    <p class="mt-2 truncate font-semibold text-slate-950">{{ $selectedBrand->company_email ?? $selectedBrand->email }}</p>
                </div>
                <div class="rounded-[1.2rem] border border-blue-100 bg-white px-4 py-3">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Domain</p>
                    <p class="mt-2 font-semibold text-slate-950">{{ $selectedBrand->mailSetting?->domain_name ?? '-' }}</p>
                </div>
                <div class="rounded-[1.2rem] border border-blue-100 bg-white px-4 py-3 sm:col-span-2">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">From Emails</p>
                    <div class="mt-3 space-y-3">
                        @forelse ($selectedBrand->brandFromEmails as $fromEmail)
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-[1rem] border border-blue-100 bg-blue-50/40 px-4 py-3">
                                <p class="text-sm font-semibold text-slate-950">{{ $fromEmail->from_address }}</p>
                                <div class="flex flex-wrap items-center gap-2">
                                    {{-- Verification status badge --}}
                                    @if ($fromEmail->is_verified)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                            Verified
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 ring-1 ring-orange-100">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                            Pending Verification
                                        </span>
                                        <button wire:click="resendVerification({{ $fromEmail->id }})" wire:loading.attr="disabled" wire:target="resendVerification({{ $fromEmail->id }})" type="button"
                                            class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-blue-700 shadow-sm transition-all duration-200 hover:border-blue-500 hover:bg-blue-50 hover:text-blue-900 hover:shadow-md hover:scale-[1.04] active:scale-95 disabled:opacity-50 disabled:cursor-wait disabled:hover:scale-100">
                                            {{-- Default icon --}}
                                            <svg wire:loading.remove wire:target="resendVerification({{ $fromEmail->id }})" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>
                                            {{-- Loading spinner --}}
                                            <svg wire:loading wire:target="resendVerification({{ $fromEmail->id }})" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                            <span wire:loading.remove wire:target="resendVerification({{ $fromEmail->id }})">Resend Verification</span>
                                            <span wire:loading wire:target="resendVerification({{ $fromEmail->id }})">Sending…</span>
                                        </button>
                                    @endif

                                    {{-- Approval status badge --}}
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $fromEmail->is_approved ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-100' }}">
                                        {{ $fromEmail->is_approved ? 'Approved' : 'Pending Admin Approval' }}
                                    </span>
                                    <button wire:click="openTestEmailModal({{ $fromEmail->id }})" type="button" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-blue-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-blue-700">
                                        Test
                                    </button>
                                </div>
                            </div>
                        @empty
                            <span class="text-sm text-slate-500">No from emails saved.</span>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-4">
                <div class="rounded-[1rem] bg-slate-50 px-4 py-3">
                    <p class="text-xs text-slate-500">From Emails</p>
                    <p class="mt-1 text-xl font-bold text-slate-950">{{ number_format($selectedBrand->brandFromEmails->count()) }}</p>
                </div>
                <div class="rounded-[1rem] bg-slate-50 px-4 py-3">
                    <p class="text-xs text-slate-500">Contacts</p>
                    <p class="mt-1 text-xl font-bold text-slate-950">{{ number_format($selectedBrand->email_contacts_count ?? 0) }}</p>
                </div>
                <div class="rounded-[1rem] bg-slate-50 px-4 py-3">
                    <p class="text-xs text-slate-500">Lists</p>
                    <p class="mt-1 text-xl font-bold text-slate-950">{{ number_format($selectedBrand->email_lists_count ?? 0) }}</p>
                </div>
                <div class="rounded-[1rem] bg-slate-50 px-4 py-3">
                    <p class="text-xs text-slate-500">Campaigns</p>
                    <p class="mt-1 text-xl font-bold text-slate-950">{{ number_format($selectedBrand->email_campaigns_count ?? 0) }}</p>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap gap-3">
                @if ($selectedBrand->id === $activeBrandId)
                    <span class="inline-flex items-center justify-center rounded-full bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-100">Active workspace</span>
                @endif
                <x-button :href="route('client.brands.edit', ['brand' => $selectedBrand->id])" variant="secondary">Edit brand</x-button>
                @if ($selectedBrand->id !== $activeBrandId)
                    <button wire:click="deleteBrand({{ $selectedBrand->id }})" data-confirm="Delete this brand workspace and all its data?" type="button" class="inline-flex items-center justify-center rounded-full border border-rose-200 bg-white px-4 py-2 text-sm font-semibold text-rose-600 transition hover:border-rose-400 hover:text-rose-700">Delete brand</button>
                @endif
            </div>
        </x-card>

        @if ($showTestEmailModal)
            @teleport('body')
                <div class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/45 px-4 py-6">
                    <div class="w-full max-w-md rounded-[1.5rem] border border-blue-100 bg-white p-6 shadow-2xl shadow-blue-950/20">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Test Email</p>
                                <h3 class="mt-2 text-2xl font-bold text-slate-950">Send test email</h3>
                            </div>
                            <button wire:click="closeTestEmailModal" type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18" />
                                </svg>
                            </button>
                        </div>

                        <div class="mt-5 rounded-[1.2rem] border border-blue-100 bg-blue-50/50 px-4 py-3">
                            <label class="text-xs font-semibold uppercase tracking-[0.2em] text-blue-600">From Email</label>
                            <input wire:model="testFromAddress" wire:keydown.enter.prevent="sendBrandTestEmail" type="email" class="mt-2 w-full rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-950 outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-200" placeholder="{{ $testFromAddress ?: 'sender@example.com' }}">
                            @error('testFromAddress') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="mt-5 space-y-5">
                            <div>
                                <label class="block text-sm font-medium text-slate-700">Send test to</label>
                                <input wire:model="testEmailRecipient" wire:keydown.enter.prevent="sendBrandTestEmail" type="email" class="mt-2 w-full rounded-2xl border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200" placeholder="{{ $testEmailRecipient ?: 'Enter recipient email' }}">
                                @error('testEmailRecipient') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                                <button wire:click="closeTestEmailModal" wire:loading.attr="disabled" wire:target="sendBrandTestEmail" type="button" class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-wait disabled:opacity-60">
                                    Cancel
                                </button>
                                <button wire:click="sendBrandTestEmail" wire:loading.attr="disabled" wire:target="sendBrandTestEmail" @disabled($testEmailSent) type="button" class="inline-flex min-w-[118px] items-center justify-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold text-white transition disabled:cursor-wait disabled:opacity-90 {{ $testEmailSent ? 'bg-emerald-600' : 'bg-blue-600 hover:bg-blue-700' }}">
                                    <svg wire:loading wire:target="sendBrandTestEmail" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                    </svg>
                                    <span wire:loading.remove wire:target="sendBrandTestEmail">{{ $testEmailSent ? 'Done' : 'Send test' }}</span>
                                    <span wire:loading wire:target="sendBrandTestEmail">Sending</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endteleport
        @endif
    @else
        <x-card eyebrow="All Brands" title="Brand List">
            <x-table>
                <table class="min-w-full divide-y divide-blue-100 text-sm">
                    <thead class="bg-blue-50/80 text-left text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Brand</th>
                            <th class="px-4 py-3 font-semibold">Domain</th>
                            <th class="px-4 py-3 font-semibold">From Emails</th>
                            <th class="px-4 py-3 font-semibold">Primary</th>
                            <th class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white">
                        @forelse ($brands as $brand)
                            @php
                                $unverifiedCount = $brand->brandFromEmails->filter(fn ($e) => $e->email_verified_at === null)->count();
                            @endphp
                            <tr>
                                <td class="px-4 py-4 font-semibold text-slate-950">
                                    <a href="{{ route('client.brands.show', ['brand' => $brand->id]) }}" class="text-blue-700 hover:text-blue-900">{{ $brand->company_name }}</a>
                                    @if ($brand->id === $activeBrandId)
                                        <span class="ml-2 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100">Active</span>
                                    @endif
                                    <span class="ml-2 rounded-full px-2 py-0.5 text-xs font-semibold {{ $brand->is_approved ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-100' }}">
                                        {{ $brand->is_approved ? 'Approved' : 'Pending' }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-slate-600">{{ $brand->mailSetting?->domain_name ?? '-' }}</td>
                                <td class="px-4 py-4 text-slate-600">
                                    <span>{{ number_format($brand->brandFromEmails->count()) }}</span>
                                    @if ($unverifiedCount > 0)
                                        <span class="ml-1.5 inline-flex items-center gap-1 rounded-full bg-orange-50 px-2 py-0.5 text-xs font-semibold text-orange-700 ring-1 ring-orange-100">
                                            {{ $unverifiedCount }} unverified
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-slate-600">{{ $brand->company_email ?? $brand->email }}</td>
                                <td class="px-4 py-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('client.brands.show', ['brand' => $brand->id]) }}" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">Details</a>
                                        <a href="{{ route('client.brands.edit', ['brand' => $brand->id]) }}" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">Edit</a>
                                        @if ($brand->id !== $activeBrandId)
                                            <button wire:click="deleteBrand({{ $brand->id }})" data-confirm="Delete this brand workspace and all its data?" type="button" class="inline-flex items-center justify-center rounded-full border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-600 transition hover:border-rose-400 hover:text-rose-700">Delete</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">No brands yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-table>
        </x-card>
    @endif
</div>
