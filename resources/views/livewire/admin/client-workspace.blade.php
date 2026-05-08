@php
    $sectionLabels = [
        'companies' => 'Brands',
        'brand' => 'Brand View',
        'smtp' => 'SMTP',
        'audience' => 'Contacts & Lists',
        'templates' => 'Templates',
        'campaigns' => 'Campaigns',
        'unsubscribed' => 'Unsubscribed',
    ];

    $audiencePageLabels = [
        'contacts' => 'Contacts',
        'lists' => 'Lists',
        'imports' => 'Imports',
    ];

    $campaignPageLabels = [
        'runs' => 'Runs',
        'selected' => 'Selected Run',
        'recipients' => 'Recipients',
    ];

    $campaignStatusClasses = function (?string $status): string {
        return match ($status) {
            \App\Models\EmailCampaign::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-700',
            \App\Models\EmailCampaign::STATUS_COMPLETED_WITH_ERRORS => 'bg-amber-100 text-amber-700',
            \App\Models\EmailCampaign::STATUS_FAILED => 'bg-rose-100 text-rose-700',
            \App\Models\EmailCampaign::STATUS_PAUSED => 'bg-sky-100 text-sky-700',
            \App\Models\EmailCampaign::STATUS_PROCESSING => 'bg-cyan-100 text-cyan-700',
            \App\Models\EmailCampaign::STATUS_QUEUED => 'bg-blue-100 text-blue-700',
            default => 'bg-slate-100 text-slate-700',
        };
    };

    $recipientFilters = [
        'all' => 'All',
        'sent' => 'Sent',
        'bounced' => 'Bounced',
    ];
@endphp

<div class="space-y-8" wire:poll.10s>
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.clients') }}" class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Back to clients
        </a>
        @if ($selectedCompany && $client->account_companies_count > 1)
            <span class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-blue-700">
                Viewing {{ $selectedCompany->company_name ?: $selectedCompany->name }}
            </span>
            <a href="{{ route('admin.clients.show', ['clientId' => $clientId, 'section' => 'companies']) }}" class="inline-flex items-center rounded-full border border-blue-200 bg-white px-4 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                Back to brands
            </a>
        @endif
    </div>

    <div class="rounded-[1.6rem] border border-blue-100 bg-white px-5 py-5 shadow-sm shadow-blue-100/50">
        <div class="space-y-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Client Details</p>
                <h2 class="mt-2 font-display text-3xl font-bold text-slate-900">{{ $client->company_name ?: $client->name }}</h2>
                <p class="mt-2 text-sm text-slate-600">
                    {{ $client->organization ?: '-' }} | {{ $client->company_email ?: $client->email }}
                </p>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $client->phone ?: '-' }} | {{ $client->address ?: '-' }}
                </p>
            </div>

            @php
                $sentCount = (int) ($stats['sent'] ?? 0);
                $bouncedCount = (int) ($stats['bounced'] ?? 0);
                $contactsCount = (int) ($stats['contacts'] ?? 0);
                $invalidCount = (int) ($stats['invalid'] ?? 0);

                $deliveryRate = ($sentCount + $bouncedCount) > 0
                    ? (int) round(($sentCount / max(1, $sentCount + $bouncedCount)) * 100)
                    : 0;
                $audienceQuality = ($contactsCount + $invalidCount) > 0
                    ? (int) round(($contactsCount / max(1, $contactsCount + $invalidCount)) * 100)
                    : 0;
            @endphp

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-[1.2rem] border border-blue-100 bg-blue-50/50 px-4 py-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-600">Credits</p>
                    <p class="mt-2 text-base font-semibold text-slate-900">{{ number_format($client->credits) }}</p>
                </div>
                <div class="rounded-[1.2rem] border border-blue-100 bg-blue-50/50 px-4 py-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-600">Brands</p>
                    <p class="mt-2 text-base font-semibold text-slate-900">{{ number_format($client->account_companies_count) }}</p>
                </div>
                <div class="rounded-[1.2rem] border border-emerald-100 bg-emerald-50/50 px-4 py-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-emerald-700">Delivery</p>
                    <p class="mt-2 text-base font-semibold text-slate-900">{{ $deliveryRate }}%</p>
                </div>
                <div class="rounded-[1.2rem] border border-cyan-100 bg-cyan-50/50 px-4 py-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-cyan-700">Audience Quality</p>
                    <p class="mt-2 text-base font-semibold text-slate-900">{{ $audienceQuality }}%</p>
                </div>

                @if ($selectedCompany)
                    <div class="rounded-[1.2rem] border border-blue-100 bg-blue-50/50 px-4 py-3 xl:col-span-2">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-600">Current Brand</p>
                        <p class="mt-2 text-base font-semibold text-slate-900">
                            {{ $selectedCompany->company_name ?: $selectedCompany->name }}
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $selectedCompany->contact_person ?: $selectedCompany->name }} | {{ $selectedCompany->company_email ?: $selectedCompany->email }}
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-[1.4rem] border border-blue-100 bg-white px-4 py-4 shadow-sm shadow-blue-100/50">
            <p class="text-xs uppercase tracking-[0.22em] text-blue-600">Sent</p>
            <p class="mt-3 text-3xl font-bold text-slate-900">{{ number_format($stats['sent']) }}</p>
        </div>
        <div class="rounded-[1.4rem] border border-blue-100 bg-white px-4 py-4 shadow-sm shadow-blue-100/50">
            <p class="text-xs uppercase tracking-[0.22em] text-blue-600">Bounced</p>
            <p class="mt-3 text-3xl font-bold text-slate-900">{{ number_format($stats['bounced']) }}</p>
        </div>
        <div class="rounded-[1.4rem] border border-blue-100 bg-white px-4 py-4 shadow-sm shadow-blue-100/50">
            <p class="text-xs uppercase tracking-[0.22em] text-blue-600">Audience</p>
            <p class="mt-3 text-3xl font-bold text-slate-900">{{ number_format($stats['contacts']) }}</p>
        </div>
        <div class="rounded-[1.4rem] border border-blue-100 bg-white px-4 py-4 shadow-sm shadow-blue-100/50">
            <p class="text-xs uppercase tracking-[0.22em] text-blue-600">Campaigns</p>
            <p class="mt-3 text-3xl font-bold text-slate-900">{{ number_format($stats['campaigns']) }}</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach ($sections as $sectionKey)
            @php
                $sectionLocked = $requiresCompanySelection && $sectionKey !== 'companies';
            @endphp

            @if ($sectionLocked)
                <button type="button" disabled class="inline-flex cursor-not-allowed rounded-full border border-slate-200 bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-400 opacity-80">
                    {{ $sectionLabels[$sectionKey] }}
                </button>
            @else
                <button wire:click="setSection('{{ $sectionKey }}')" type="button" class="inline-flex rounded-full border px-4 py-2 text-sm font-semibold transition {{ $section === $sectionKey ? 'border-blue-500 bg-blue-600 text-white shadow-lg shadow-blue-200/70' : 'border-blue-200 bg-white text-blue-700 hover:border-blue-300 hover:bg-blue-50' }}">
                    {{ $sectionLabels[$sectionKey] }}
                </button>
            @endif
        @endforeach
    </div>

    @if ($requiresCompanySelection)
        <div class="rounded-[1.5rem] border border-blue-200 bg-blue-50/70 px-5 py-4 text-sm text-blue-800 shadow-sm">
            Select a brand first. After that, the contacts page opens first and the remaining pages become available for that selected brand.
        </div>
    @endif

    @if ($section === 'companies')
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Brands</p>
                <p class="mt-1 text-sm text-slate-500">Create and edit brand sender domains for this client.</p>
            </div>
            <button wire:click="openCreateWorkspaceBrandModal" type="button" class="inline-flex rounded-full bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:bg-blue-700">
                Create brand
            </button>
        </div>

        <div class="space-y-4 lg:hidden">
                @forelse ($companies as $company)
                    <div class="rounded-[1.35rem] border {{ $selectedCompany?->id === $company->id ? 'border-blue-200 bg-blue-50/60' : 'border-blue-100 bg-white/90' }} px-4 py-4 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $company->company_name ?: $company->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $company->plan?->name ?? 'No plan' }} | {{ number_format($company->credits) }} credits</p>
                            </div>
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $company->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ str($company->status ?: 'active')->headline() }}
                            </span>
                        </div>

                        <div class="mt-4 grid gap-3 text-sm text-slate-600 sm:grid-cols-2">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Organization</p>
                                <p class="mt-1">{{ $client->organization ?: '-' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $company->company_email ?: $company->email }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $client->name }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Updated</p>
                                <p class="mt-1">{{ optional($company->updated_at)->format('d M Y, h:i A') ?? '-' }}</p>
                                @if ($selectedCompany?->id === $company->id)
                                    <span class="mt-2 inline-flex rounded-full bg-blue-100 px-3 py-1 text-[11px] font-semibold text-blue-700">Active data view</span>
                                @endif
                            </div>
                        </div>

                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-[1rem] border border-blue-100 bg-blue-50/50 px-3 py-3 text-sm text-slate-600">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-600">Audience Counts</p>
                                <div class="mt-2 grid grid-cols-2 gap-2">
                                    <span>{{ number_format($company->email_contacts_count) }} total</span>
                                    <span>{{ number_format($company->valid_contacts_count) }} valid</span>
                                    <span>{{ number_format($company->invalid_contacts_count) }} invalid</span>
                                    <span>{{ number_format($company->unsubscribes_count) }} unsubscribed</span>
                                </div>
                                <p class="mt-2 text-xs text-slate-500">{{ number_format($company->email_lists_count) }} lists | {{ number_format($company->pending_invoices_count) }} pending invoices</p>
                            </div>
                            <div class="rounded-[1rem] border border-blue-100 bg-white px-3 py-3 text-sm text-slate-600">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-600">Campaign Counts</p>
                                <p class="mt-2"><span class="font-semibold text-blue-700">{{ number_format($company->email_campaigns_count) }}</span> total runs</p>
                                <p class="mt-1"><span class="font-semibold text-emerald-700">{{ number_format($company->sent_recipients_count) }}</span> success</p>
                                <p class="mt-1"><span class="font-semibold text-fuchsia-700">{{ number_format($company->bounced_recipients_count) }}</span> bounced</p>
                            </div>
                        </div>

                        <div class="mt-4 grid gap-2 sm:grid-cols-2">
                            <button wire:click="toggleCompanyApproval({{ $company->id }})" data-confirm="{{ $company->is_approved ? 'Remove approval for this brand?' : 'Approve this brand?' }}" type="button" class="inline-flex w-full items-center justify-center rounded-full border px-4 py-2.5 text-sm font-semibold transition {{ $company->is_approved ? 'border-amber-200 bg-white text-amber-700 hover:bg-amber-50' : 'border-emerald-200 bg-emerald-600 text-white hover:bg-emerald-700' }}">
                                {{ $company->is_approved ? 'Remove approval' : 'Approve brand' }}
                            </button>
                            <button wire:click="openCompanyBrandView({{ $company->id }})" type="button" class="inline-flex w-full items-center justify-center rounded-full border border-blue-200 bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                                View brand
                            </button>
                            <button wire:click="openEditWorkspaceBrandModal({{ $company->id }})" type="button" class="inline-flex w-full items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                Edit brand
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-8 text-center text-sm text-slate-500">No brands found.</div>
                @endforelse
        </div>

        <div class="hidden lg:block">
            <x-table>
                <table class="min-w-full divide-y divide-blue-100 text-sm">
                    <thead class="bg-blue-50/80 text-left text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Brand</th>
                            <th class="px-4 py-3 font-semibold">Organization</th>
                            <th class="px-4 py-3 font-semibold">Audience Counts</th>
                            <th class="px-4 py-3 font-semibold">Campaign Counts</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold">Actions</th>
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Updated</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white/90">
                        @forelse ($companies as $company)
                            <tr class="{{ $selectedCompany?->id === $company->id ? 'bg-blue-50/60' : '' }}">
                                <td class="px-4 py-4 align-top">
                                    <p class="font-semibold text-slate-900">{{ $company->company_name ?: $company->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $company->plan?->name ?? 'No plan' }} | {{ number_format($company->credits) }} credits</p>
                                    @if ($selectedCompany?->id === $company->id)
                                        <span class="mt-2 inline-flex rounded-full bg-blue-100 px-3 py-1 text-[11px] font-semibold text-blue-700">Active data view</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 align-top text-slate-600">
                                    <p>{{ $client->organization ?: '-' }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $company->company_email ?: $company->email }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $client->name }}</p>
                                </td>
                                <td class="px-4 py-4 align-top text-slate-600">
                                    <div class="grid gap-2 sm:grid-cols-2">
                                        <span>{{ number_format($company->email_contacts_count) }} total</span>
                                        <span>{{ number_format($company->valid_contacts_count) }} valid</span>
                                        <span>{{ number_format($company->invalid_contacts_count) }} invalid</span>
                                        <span>{{ number_format($company->unsubscribes_count) }} unsubscribed</span>
                                    </div>
                                    <p class="mt-2 text-xs text-slate-500">{{ number_format($company->email_lists_count) }} lists | {{ number_format($company->pending_invoices_count) }} pending invoices</p>
                                </td>
                                <td class="px-4 py-4 align-top text-slate-600">
                                    <p><span class="font-semibold text-blue-700">{{ number_format($company->email_campaigns_count) }}</span> total runs</p>
                                    <p class="mt-1"><span class="font-semibold text-emerald-700">{{ number_format($company->sent_recipients_count) }}</span> success</p>
                                    <p class="mt-1"><span class="font-semibold text-fuchsia-700">{{ number_format($company->bounced_recipients_count) }}</span> bounced</p>
                                </td>
                                <td class="px-4 py-4 align-top">
                                    <div class="space-y-2">
                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $company->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ str($company->status ?: 'active')->headline() }}</span>
                                        <span class="block w-fit rounded-full px-3 py-1 text-xs font-semibold {{ $company->is_approved ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700' }}">
                                            {{ $company->is_approved ? 'Approved' : 'Pending Approval' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-4 align-top">
                                    <div class="flex flex-wrap gap-2 whitespace-nowrap">
                                        <button wire:click="toggleCompanyApproval({{ $company->id }})" data-confirm="{{ $company->is_approved ? 'Remove approval for this brand?' : 'Approve this brand?' }}" type="button" class="inline-flex rounded-full border px-3 py-2 text-xs font-semibold transition {{ $company->is_approved ? 'border-amber-200 bg-white text-amber-700 hover:bg-amber-50' : 'border-emerald-200 bg-emerald-600 text-white hover:bg-emerald-700' }}">
                                            {{ $company->is_approved ? 'Remove approval' : 'Approve brand' }}
                                        </button>
                                        <button wire:click="openCompanyBrandView({{ $company->id }})" type="button" class="inline-flex rounded-full border border-blue-200 bg-blue-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-blue-700">
                                            View brand
                                        </button>
                                        <button wire:click="openEditWorkspaceBrandModal({{ $company->id }})" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                            Edit brand
                                        </button>
                                    </div>
                                </td>
                                <td class="px-4 py-4 align-top whitespace-nowrap text-slate-600">{{ optional($company->updated_at)->format('d M Y, h:i A') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-500">No brands found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-table>
        </div>
    @endif

    @if (in_array($section, ['brand', 'smtp'], true))
        @if ($selectedCompany)
            @php
                $senderApproval = $selectedCompany->senderApprovalState();
                $primaryFromAddress = $selectedCompany->mailSetting?->from_address ?: ($selectedCompany->company_email ?: $selectedCompany->email);
                $smtpFromOptions = $selectedCompany->brandFromEmails
                    ->pluck('from_address')
                    ->filter()
                    ->merge([$selectedCompany->mailSetting?->from_address, $selectedCompany->company_email, $selectedCompany->email])
                    ->filter()
                    ->map(fn ($email) => strtolower(trim((string) $email)))
                    ->unique()
                    ->values();
            @endphp

            <x-card title="{{ $section === 'smtp' ? 'Brand SMTP' : 'Brand View' }}">
                <div class="space-y-6">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="rounded-[1.4rem] border border-blue-100 bg-white px-5 py-4">
                            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-blue-600">Brand Name</p>
                            <p class="mt-2 text-2xl font-semibold text-slate-950">{{ $selectedCompany->company_name ?: $selectedCompany->name }}</p>
                        </div>
                        <div class="rounded-[1.4rem] border border-blue-100 bg-white px-5 py-4">
                            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-blue-600">Domain</p>
                            <p class="mt-2 break-words font-semibold text-slate-950">{{ $selectedCompany->mailSetting?->domain_name ?: '-' }}</p>
                        </div>
                    </div>

                    <div class="rounded-[1.2rem] border border-blue-100 bg-white px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-blue-600">From Emails</p>
                        <div class="mt-3 space-y-3">
                            @forelse ($selectedCompany->brandFromEmails as $fromEmail)
                                <div class="rounded-[1rem] border border-blue-100 bg-blue-50/40 px-4 py-3">
                                    <p class="text-sm font-semibold text-slate-950">{{ $fromEmail->from_address }}</p>
                                </div>
                            @empty
                                <span class="text-sm text-slate-500">No from emails saved.</span>
                            @endforelse
                        </div>
                    </div>

                    @if ($section === 'smtp')
                    <div class="rounded-[1.4rem] border border-blue-100 bg-white px-5 py-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-blue-600">Brand SMTP</p>
                                <p class="mt-2 text-sm text-slate-500">Configure the ZeptoMail SMTP account used by this brand only.</p>
                            </div>
                            <span class="inline-flex rounded-full px-4 py-2 text-sm font-semibold {{ $smtpCredentialId ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-100' }}">
                                {{ $smtpCredentialId ? 'Configured' : 'Not configured' }}
                            </span>
                        </div>

                        <form wire:submit="saveBrandSmtpCredential" class="mt-5 grid gap-5 lg:grid-cols-2">
                            <div class="lg:col-span-2">
                                <label class="block text-sm font-medium text-slate-700">SMTP Provider *</label>
                                <select wire:model.live="smtpProvider" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400">
                                    @foreach ($smtpProviderPresets as $providerKey => $providerPreset)
                                        <option value="{{ $providerKey }}">{{ $providerPreset['label'] }}</option>
                                    @endforeach
                                </select>
                                @error('smtpProvider') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">SMTP Host *</label>
                                <input wire:model="smtpHost" type="text" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400" placeholder="{{ $activeSmtpProviderPreset['host'] ?: 'smtp.example.com' }}">
                                @error('smtpHost') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">Port *</label>
                                <input wire:model="smtpPort" type="number" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400" placeholder="587">
                                @error('smtpPort') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">SMTP Username *</label>
                                <input wire:model="smtpUsername" type="text" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400" placeholder="{{ $activeSmtpProviderPreset['username'] ?: 'SMTP username' }}">
                                @error('smtpUsername') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">SMTP Password / Token *</label>
                                <div class="mt-1.5 flex gap-2">
                                    <input wire:model="smtpPassword" type="{{ $showSmtpPassword ? 'text' : 'password' }}" autocomplete="off" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400" placeholder="SMTP token">
                                    <button wire:click="toggleSmtpPasswordVisibility" type="button" title="{{ $showSmtpPassword ? 'Hide token' : 'Show token' }}" aria-label="{{ $showSmtpPassword ? 'Hide token' : 'Show token' }}" class="inline-flex h-[50px] w-[54px] shrink-0 items-center justify-center rounded-xl border border-blue-200 bg-white text-blue-700 transition hover:bg-blue-50">
                                        @if ($showSmtpPassword)
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.6 10.6a2 2 0 0 0 2.8 2.8" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.9 4.2A10.5 10.5 0 0 1 12 4c5.5 0 9 5 9 8a8.2 8.2 0 0 1-2.3 4.4" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.1 6.1C4.2 7.5 3 9.7 3 12c0 3 3.5 8 9 8 1.7 0 3.2-.5 4.5-1.2" />
                                            </svg>
                                        @else
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.1 12S5.5 5 12 5s9.9 7 9.9 7-3.4 7-9.9 7-9.9-7-9.9-7Z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                        @endif
                                    </button>
                                </div>
                                @error('smtpPassword') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">Encryption *</label>
                                <select wire:model="smtpEncryption" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400">
                                    <option value="tls">TLS</option>
                                    <option value="ssl">SSL</option>
                                </select>
                                @error('smtpEncryption') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">From Email *</label>
                                <select wire:model="smtpFromAddress" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400">
                                    @forelse ($smtpFromOptions as $fromOption)
                                        <option value="{{ $fromOption }}">{{ $fromOption }}</option>
                                    @empty
                                        <option value="">No brand sender email available</option>
                                    @endforelse
                                </select>
                                @error('smtpFromAddress') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">From Name</label>
                                <input wire:model="smtpFromName" type="text" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400" placeholder="{{ $selectedCompany->company_name ?: $selectedCompany->name }}">
                                @error('smtpFromName') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                            <div class="lg:col-span-2 border-t border-blue-100 pt-5">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-blue-600">{{ $activeSmtpProviderPreset['label'] }} Bounce Setup</p>
                                        <p class="mt-1 text-sm text-slate-500">{{ $activeSmtpProviderPreset['webhook'] }}</p>
                                    </div>
                                    <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100">
                                        {{ ($activeSmtpProviderPreset['bounce_method'] ?? 'webhook') === 'mailbox' ? 'SMTP + Mailbox scan' : 'SMTP + Webhook' }}
                                    </span>
                                </div>
                                <div class="mt-4 grid gap-4 lg:grid-cols-3">
                                    <div class="lg:col-span-2">
                                        @if (($activeSmtpProviderPreset['bounce_method'] ?? 'webhook') === 'mailbox')
                                            <label class="block text-sm font-medium text-slate-700">Mailbox scan</label>
                                            <div class="mt-1.5 grid gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 sm:grid-cols-3">
                                                <span><span class="font-semibold">Host:</span> imap.gmail.com</span>
                                                <span><span class="font-semibold">Port:</span> 993 SSL</span>
                                                <span><span class="font-semibold">Folder:</span> INBOX</span>
                                            </div>
                                        @else
                                            <label class="block text-sm font-medium text-slate-700">Webhook URL</label>
                                            <input type="text" readonly value="{{ $smtpProvider === 'zeptomail' ? $zeptoWebhookUrl : $genericWebhookUrl }}" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 font-mono text-sm text-slate-700 outline-none">
                                        @endif
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700">{{ ($activeSmtpProviderPreset['bounce_method'] ?? 'webhook') === 'mailbox' ? 'Automatic checks' : 'Events to enable' }}</label>
                                        <div class="mt-1.5 flex min-h-[46px] flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                            @foreach ($activeSmtpProviderPreset['events'] as $eventLabel)
                                                <span class="inline-flex rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">{{ $eventLabel }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                                    @if (($activeSmtpProviderPreset['bounce_method'] ?? 'webhook') === 'mailbox')
                                        {{ $activeSmtpProviderPreset['label'] }} bounce tracking uses the saved SMTP app password for IMAP and the scheduled mailbox scanner marks matching campaign recipients as bounced automatically.
                                    @else
                                        {{ $activeSmtpProviderPreset['label'] }} bounce tracking marks matching campaign recipients as bounced when the provider sends bounce events to this webhook URL.
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-end">
                                <button type="submit" class="rounded-full bg-blue-600 px-6 py-2.5 text-sm font-bold text-white transition hover:bg-blue-700">Save SMTP</button>
                            </div>
                        </form>

                    </div>

                    <div class="rounded-[1.4rem] border border-blue-100 bg-white px-5 py-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-blue-600">From Emails</p>
                            </div>
                            <span class="inline-flex rounded-full bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700 ring-1 ring-blue-100">
                                {{ number_format($selectedCompany->brandFromEmails->count()) }} senders
                            </span>
                        </div>

                        <div class="mt-4 space-y-3">
                            @forelse ($selectedCompany->brandFromEmails as $fromEmail)
                                @php
                                    $isCurrentFromEmail = strtolower(trim($fromEmail->from_address ?? '')) === strtolower(trim($primaryFromAddress ?? ''));
                                @endphp
                                <div class="flex flex-col gap-3 rounded-[1rem] border border-blue-100 bg-slate-50 px-4 py-4 lg:flex-row lg:items-center lg:justify-between">
                                    <div>
                                        <p class="font-semibold text-slate-950">{{ $fromEmail->from_address }}</p>
                                        @if ($isCurrentFromEmail)
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $fromEmail->is_approved ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-100' }}">
                                            {{ $fromEmail->is_approved ? 'Approved' : 'Pending Approval' }}
                                        </span>
                                        <button wire:click="toggleBrandFromEmailApproval({{ $selectedCompany->id }}, {{ $fromEmail->id }})" data-confirm="{{ $fromEmail->is_approved ? 'Remove approval for this sender email?' : 'Approve this sender email?' }}" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                            {{ $fromEmail->is_approved ? 'Remove Approval' : 'Approve Email' }}
                                        </button>
                                        <button wire:click="openBrandSmtpTestModal({{ $fromEmail->id }})" type="button" class="inline-flex rounded-full border border-blue-200 bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">
                                            Test
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-[1rem] border border-dashed border-blue-200 bg-blue-50/60 px-4 py-6 text-sm text-slate-500">No sender emails saved for this brand.</div>
                            @endforelse
                        </div>
                    </div>

                    @if ($showSmtpTestModal)
                        @teleport('body')
                            <div class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/45 px-4 py-6">
                                <div class="w-full max-w-md rounded-[1.5rem] border border-blue-100 bg-white p-6 shadow-2xl shadow-blue-950/20">
                                    <div class="flex items-start justify-between gap-4">
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Test Email</p>
                                            <h3 class="mt-2 text-2xl font-bold text-slate-950">Send test email</h3>
                                        </div>
                                        <button wire:click="closeBrandSmtpTestModal" type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18" />
                                            </svg>
                                        </button>
                                    </div>

                                    <div class="mt-5 rounded-[1.2rem] border border-blue-100 bg-blue-50/50 px-4 py-3">
                                        <label class="text-xs font-semibold uppercase tracking-[0.2em] text-blue-600">From Email</label>
                                        <input wire:model="smtpTestFromAddress" wire:keydown.enter.prevent="sendBrandSmtpTestEmail" type="email" class="mt-2 w-full rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-950 outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-200" placeholder="{{ $smtpTestFromAddress ?: 'sender@example.com' }}">
                                        @error('smtpTestFromAddress') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="mt-5 space-y-5">
                                        <div>
                                            <label class="block text-sm font-medium text-slate-700">Send test to</label>
                                            <input wire:model="smtpTestEmail" wire:keydown.enter.prevent="sendBrandSmtpTestEmail" type="email" class="mt-2 w-full rounded-2xl border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200" placeholder="test@example.com">
                                            @error('smtpTestEmail') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                                        </div>

                                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                                            <button wire:click="closeBrandSmtpTestModal" wire:loading.attr="disabled" wire:target="sendBrandSmtpTestEmail" type="button" class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-wait disabled:opacity-60">
                                                Cancel
                                            </button>
                                            <button wire:click="sendBrandSmtpTestEmail" wire:loading.attr="disabled" wire:target="sendBrandSmtpTestEmail" @disabled($smtpTestEmailSent) type="button" class="inline-flex min-w-[118px] items-center justify-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold text-white transition disabled:cursor-wait disabled:opacity-90 {{ $smtpTestEmailSent ? 'bg-emerald-600' : 'bg-blue-600 hover:bg-blue-700' }}">
                                                <svg wire:loading wire:target="sendBrandSmtpTestEmail" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                                </svg>
                                                <span wire:loading.remove wire:target="sendBrandSmtpTestEmail">{{ $smtpTestEmailSent ? 'Done' : 'Send test' }}</span>
                                                <span wire:loading wire:target="sendBrandSmtpTestEmail">Sending</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endteleport
                    @endif

                    <div class="flex flex-wrap gap-3">
                        <button wire:click="openEditWorkspaceBrandModal({{ $selectedCompany->id }})" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                            Edit brand
                        </button>
                        <button wire:click="openCreateWorkspaceBrandModal" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                            Create brand
                        </button>
                        <button wire:click="openCompanyContacts({{ $selectedCompany->id }})" type="button" class="inline-flex rounded-full border border-blue-200 bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">
                            Open contacts and lists
                        </button>
                        <a href="{{ route('admin.clients.show', ['clientId' => $clientId, 'section' => 'companies']) }}" class="inline-flex rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                            Back to brands
                        </a>
                    </div>
                    @endif
                </div>
            </x-card>
        @endif
    @endif

    @if ($section === 'audience')
        <x-card title="Audience Summary">
            <div class="space-y-4">
                @if ($selectedCompany && $client->account_companies_count > 1)
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="inline-flex rounded-full bg-blue-50 px-4 py-2 font-semibold text-blue-700 ring-1 ring-blue-100">
                            Brand: {{ $selectedCompany->company_name ?: $selectedCompany->name }}
                        </span>
                        <a href="{{ route('admin.clients.show', ['clientId' => $clientId, 'section' => 'companies']) }}" class="inline-flex rounded-full border border-blue-200 bg-white px-4 py-2 font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                            Change brand
                        </a>
                    </div>
                @endif
            </div>
        </x-card>

        <div class="flex flex-wrap gap-2">
            @foreach ($audiencePageLabels as $pageKey => $pageLabel)
                <button wire:click="setAudiencePage('{{ $pageKey }}')" type="button" class="inline-flex rounded-full border px-4 py-2 text-sm font-semibold transition {{ $audiencePage === $pageKey ? 'border-blue-500 bg-blue-600 text-white shadow-lg shadow-blue-200/70' : 'border-blue-200 bg-white text-blue-700 hover:border-blue-300 hover:bg-blue-50' }}">
                    {{ $pageLabel }}
                </button>
            @endforeach
        </div>

        @if ($audiencePage === 'contacts')
            <x-card title="Contacts">
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-2">
                    <div class="rounded-[1.25rem] border border-blue-100 bg-blue-50/70 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-blue-600">Total Contacts</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($audienceSummary['total_contacts'] ?? 0) }}</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-emerald-100 bg-emerald-50/80 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-emerald-700">Valid</p>
                        <p class="mt-2 text-2xl font-semibold text-emerald-800">{{ number_format($audienceSummary['valid_contacts'] ?? 0) }}</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-rose-100 bg-rose-50/80 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-rose-700">Invalid</p>
                        <p class="mt-2 text-2xl font-semibold text-rose-800">{{ number_format($audienceSummary['invalid_contacts'] ?? 0) }}</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-amber-100 bg-amber-50/80 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-amber-700">Unsubscribed</p>
                        <p class="mt-2 text-2xl font-semibold text-amber-800">{{ number_format($audienceSummary['unsubscribed'] ?? 0) }}</p>
                    </div>
                </div>
                <div class="mt-5 rounded-[1.25rem] border border-blue-100 bg-white px-4 py-4 text-sm text-slate-600">
                    <p><span class="font-semibold text-slate-900">Lists:</span> {{ number_format($audienceSummary['lists'] ?? 0) }}</p>
                    <p class="mt-2"><span class="font-semibold text-slate-900">Scope:</span> {{ $selectedCompany?->company_name ?: ($client->company_name ?: $client->name) }}</p>
                </div>

                <div class="mt-6">
                    <p class="mb-3 text-sm font-semibold text-slate-900">List Based Details</p>
                    <x-table>
                        <table class="min-w-full divide-y divide-blue-100 text-sm">
                            <thead class="bg-blue-50/80 text-left text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">List</th>
                                    <th class="px-4 py-3 font-semibold">Contacts</th>
                                    <th class="px-4 py-3 font-semibold">Valid</th>
                                    <th class="px-4 py-3 font-semibold">Invalid</th>
                                    <th class="px-4 py-3 font-semibold">Unsubscribed</th>
                                    <th class="px-4 py-3 font-semibold">Campaigns</th>
                                    <th class="px-4 py-3 font-semibold">Updated</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                                @forelse ($audienceLists as $list)
                                    <tr>
                                        <td class="px-4 py-4">
                                            <p class="font-semibold text-slate-900">{{ $list->name }}</p>
                                            <p class="mt-1 text-xs text-slate-500">{{ $list->company?->company_name ?: $list->company?->name }}</p>
                                        </td>
                                        <td class="px-4 py-4 text-slate-600">{{ number_format($list->contacts_count) }}</td>
                                        <td class="px-4 py-4 font-semibold text-emerald-700">{{ number_format($list->valid_contacts_count) }}</td>
                                        <td class="px-4 py-4 font-semibold text-rose-700">{{ number_format($list->invalid_contacts_count) }}</td>
                                        <td class="px-4 py-4 font-semibold text-amber-700">{{ number_format($list->unsubscribed_contacts_count) }}</td>
                                        <td class="px-4 py-4 text-slate-600">{{ number_format($list->campaigns_count) }}</td>
                                        <td class="px-4 py-4 text-slate-600 whitespace-nowrap">{{ optional($list->updated_at)->format('d M Y, h:i A') ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">No lists found for this brand.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </x-table>
                    <div class="mt-4">{{ $audienceLists?->links() }}</div>
                </div>
            </x-card>
        @endif

        @if ($audiencePage === 'lists')
            <x-card title="Lists">
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-[1.25rem] border border-blue-100 bg-blue-50/70 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-blue-600">Total Lists</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($listSummary['total_lists'] ?? 0) }}</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-cyan-100 bg-cyan-50/80 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-cyan-700">Memberships</p>
                        <p class="mt-2 text-2xl font-semibold text-cyan-800">{{ number_format($listSummary['total_memberships'] ?? 0) }}</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-emerald-100 bg-emerald-50/80 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-emerald-700">Campaign Usage</p>
                        <p class="mt-2 text-2xl font-semibold text-emerald-800">{{ number_format($listSummary['campaign_usage'] ?? 0) }}</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-slate-200 bg-white px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-slate-500">Columns Total</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($listSummary['columns_total'] ?? 0) }}</p>
                    </div>
                </div>

                <div class="mt-6">
                    <x-table>
                        <table class="min-w-full divide-y divide-blue-100 text-sm">
                            <thead class="bg-blue-50/80 text-left text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">List</th>
                                    <th class="px-4 py-3 font-semibold">Contacts</th>
                                    <th class="px-4 py-3 font-semibold">Valid</th>
                                    <th class="px-4 py-3 font-semibold">Invalid</th>
                                    <th class="px-4 py-3 font-semibold">Unsubscribed</th>
                                    <th class="px-4 py-3 font-semibold">Columns</th>
                                    <th class="px-4 py-3 font-semibold">Campaigns</th>
                                    <th class="px-4 py-3 font-semibold">Updated</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                                @forelse ($audienceLists as $list)
                                    <tr>
                                        <td class="px-4 py-4">
                                            <p class="font-semibold text-slate-900">{{ $list->name }}</p>
                                            <p class="mt-1 text-xs text-slate-500">{{ $list->company?->company_name ?: $list->company?->name }}</p>
                                        </td>
                                        <td class="px-4 py-4 text-slate-600">{{ number_format($list->contacts_count) }}</td>
                                        <td class="px-4 py-4 font-semibold text-emerald-700">{{ number_format($list->valid_contacts_count) }}</td>
                                        <td class="px-4 py-4 font-semibold text-rose-700">{{ number_format($list->invalid_contacts_count) }}</td>
                                        <td class="px-4 py-4 font-semibold text-amber-700">{{ number_format($list->unsubscribed_contacts_count) }}</td>
                                        <td class="px-4 py-4 text-slate-600">{{ number_format($list->column_count ?? 0) }}</td>
                                        <td class="px-4 py-4 text-slate-600">{{ number_format($list->campaigns_count) }}</td>
                                        <td class="px-4 py-4 text-slate-600 whitespace-nowrap">{{ optional($list->updated_at)->format('d M Y, h:i A') ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-4 py-8 text-center text-slate-500">No lists found for this brand.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </x-table>
                    <div class="mt-4">{{ $audienceLists?->links() }}</div>
                </div>
            </x-card>
        @endif

        @if ($audiencePage === 'imports')
            <x-card title="Imports">
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-[1.25rem] border border-blue-100 bg-blue-50/70 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-blue-600">Imports</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($importSummary['total_imports'] ?? 0) }}</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-slate-200 bg-white px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-slate-500">Rows</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($importSummary['total_rows'] ?? 0) }}</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-emerald-100 bg-emerald-50/80 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-emerald-700">Valid Rows</p>
                        <p class="mt-2 text-2xl font-semibold text-emerald-800">{{ number_format($importSummary['valid_rows'] ?? 0) }}</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-rose-100 bg-rose-50/80 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-rose-700">Invalid Rows</p>
                        <p class="mt-2 text-2xl font-semibold text-rose-800">{{ number_format($importSummary['invalid_rows'] ?? 0) }}</p>
                    </div>
                </div>
            </x-card>
        @endif
    @endif

    @if ($section === 'templates')
        <x-card title="Template Filters">
            <input wire:model.live.debounce.300ms="templateSearch" type="search" placeholder="Search templates" class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
        </x-card>

        <x-table>
            <table class="min-w-full divide-y divide-blue-100 text-sm">
                <thead class="bg-blue-50/80 text-left text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Draft</th>
                        <th class="px-4 py-3 font-semibold">Sender</th>
                        <th class="px-4 py-3 font-semibold">Usage</th>
                        <th class="px-4 py-3 font-semibold">Latest Run</th>
                        <th class="px-4 py-3 font-semibold">Updated</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                    @forelse ($templates as $template)
                        <tr>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-900">{{ $template->title }}</p>
                                <p class="mt-1 text-xs font-semibold text-blue-600">{{ $template->client?->company_name ?: $template->client?->name }}</p>
                                <p class="mt-1 text-sm text-slate-600">{{ $template->subject }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $template->content_preview }}</p>
                                <button wire:click="previewTemplate({{ $template->id }})" type="button" class="mt-3 inline-flex rounded-full border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                    Preview content
                                </button>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                <p>{{ $template->sender_summary }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $template->reply_to_summary }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                <p>{{ number_format($template->campaigns_count) }} runs</p>
                                <p class="mt-1">{{ number_format($template->active_campaigns_count) }} active</p>
                                <p class="mt-1">{{ number_format($template->image_count) }} images</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                @if ($template->latestCampaign)
                                    <p>{{ $template->latestCampaign->name ?: 'Run #'.$template->latestCampaign->id }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $template->latestCampaign->emailList?->name ?? 'List removed' }}</p>
                                @else
                                    <p>-</p>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ optional($template->updated_at)->format('d M Y, h:i A') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">No templates found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-table>
        <div>{{ $templates?->links() }}</div>
    @endif

    @if ($selectedTemplate)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6">
            <div class="absolute inset-0 bg-slate-950/20" wire:click="closeTemplatePreview"></div>

            <div class="relative z-10 w-full max-w-5xl max-h-[calc(100vh-75px)] overflow-hidden rounded-[2rem] border border-blue-100 bg-white p-6 shadow-[0_45px_120px_-40px_rgba(37,99,235,0.45)] sm:p-8">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Template Preview</p>
                        <h3 class="mt-2 text-2xl font-bold text-slate-950">{{ $selectedTemplate->title }}</h3>
                        <p class="mt-2 text-sm text-slate-500">{{ $selectedTemplate->subject }}</p>
                    </div>
                    <button type="button" wire:click="closeTemplatePreview" class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-blue-100 bg-blue-50/70 text-slate-500 transition hover:border-blue-200 hover:bg-white hover:text-slate-700" aria-label="Close preview">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-[1.15rem] border border-blue-100 bg-blue-50/60 px-4 py-3">
                        <p class="text-xs uppercase tracking-[0.2em] text-blue-600">Company</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $selectedTemplate->client?->company_name ?: $selectedTemplate->client?->name }}</p>
                    </div>
                    <div class="rounded-[1.15rem] border border-blue-100 bg-white px-4 py-3">
                        <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Sender</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $selectedTemplate->sender_summary }}</p>
                    </div>
                    <div class="rounded-[1.15rem] border border-blue-100 bg-white px-4 py-3">
                        <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Reply-To</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $selectedTemplate->reply_to_summary }}</p>
                    </div>
                </div>

                <div class="mt-6 max-h-[calc(100vh-310px)] overflow-y-auto rounded-[1.5rem] border border-blue-100 bg-slate-50 p-5">
                    <div class="prose prose-slate max-w-none">
                        {!! $selectedTemplate->body !!}
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($section === 'campaigns')
        <x-card title="Campaign Summary">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-[1.25rem] border border-blue-100 bg-blue-50/70 px-4 py-4">
                    <p class="text-xs uppercase tracking-[0.22em] text-blue-600">Total Runs</p>
                    <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($campaignSummary['total_runs'] ?? 0) }}</p>
                </div>
                <div class="rounded-[1.25rem] border border-cyan-100 bg-cyan-50/80 px-4 py-4">
                    <p class="text-xs uppercase tracking-[0.22em] text-cyan-700">Active Runs</p>
                    <p class="mt-2 text-2xl font-semibold text-cyan-800">{{ number_format($campaignSummary['active_runs'] ?? 0) }}</p>
                </div>
                <div class="rounded-[1.25rem] border border-emerald-100 bg-emerald-50/80 px-4 py-4">
                    <p class="text-xs uppercase tracking-[0.22em] text-emerald-700">Completed Runs</p>
                    <p class="mt-2 text-2xl font-semibold text-emerald-800">{{ number_format($campaignSummary['completed_runs'] ?? 0) }}</p>
                </div>
                <div class="rounded-[1.25rem] border border-emerald-100 bg-emerald-50/80 px-4 py-4">
                    <p class="text-xs uppercase tracking-[0.22em] text-emerald-700">Success</p>
                    <p class="mt-2 text-2xl font-semibold text-emerald-800">{{ number_format($campaignSummary['sent_recipients'] ?? 0) }}</p>
                </div>
                <div class="rounded-[1.25rem] border border-fuchsia-100 bg-fuchsia-50/80 px-4 py-4">
                    <p class="text-xs uppercase tracking-[0.22em] text-fuchsia-700">Bounced</p>
                    <p class="mt-2 text-2xl font-semibold text-fuchsia-800">{{ number_format($campaignSummary['bounced_recipients'] ?? 0) }}</p>
                </div>
            </div>

            <div class="mt-5 grid gap-4 md:grid-cols-[1.4fr_1fr]">
                <select wire:model.live="campaignStatusFilter" class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                    <option value="">All campaign statuses</option>
                    <option value="{{ \App\Models\EmailCampaign::STATUS_QUEUED }}">Queued</option>
                    <option value="{{ \App\Models\EmailCampaign::STATUS_PROCESSING }}">Processing</option>
                    <option value="{{ \App\Models\EmailCampaign::STATUS_PAUSED }}">Paused</option>
                    <option value="{{ \App\Models\EmailCampaign::STATUS_COMPLETED }}">Completed</option>
                    <option value="{{ \App\Models\EmailCampaign::STATUS_COMPLETED_WITH_ERRORS }}">Completed With Errors</option>
                </select>
                <div class="flex flex-wrap gap-2">
                    <button wire:click="setCampaignPage('runs')" type="button" class="inline-flex rounded-full border px-4 py-2 text-sm font-semibold transition {{ $campaignPage === 'runs' ? 'border-blue-500 bg-blue-600 text-white shadow-lg shadow-blue-200/70' : 'border-blue-200 bg-white text-blue-700 hover:border-blue-300 hover:bg-blue-50' }}">
                        Send Run Exports
                    </button>
                    <button wire:click="setCampaignPage('selected')" type="button" class="inline-flex rounded-full border px-4 py-2 text-sm font-semibold transition {{ $campaignPage === 'selected' ? 'border-blue-500 bg-blue-600 text-white shadow-lg shadow-blue-200/70' : 'border-blue-200 bg-white text-blue-700 hover:border-blue-300 hover:bg-blue-50' }}">
                        Focus Report
                    </button>
                    <button wire:click="setCampaignPage('recipients')" type="button" class="inline-flex rounded-full border px-4 py-2 text-sm font-semibold transition {{ $campaignPage === 'recipients' ? 'border-blue-500 bg-blue-600 text-white shadow-lg shadow-blue-200/70' : 'border-blue-200 bg-white text-blue-700 hover:border-blue-300 hover:bg-blue-50' }}">
                        Bounced List
                    </button>
                </div>
            </div>
        </x-card>

        @if ($campaignPage === 'runs')
            <x-card eyebrow="Exports" title="Send Run Exports">
                <x-table>
                    <table class="min-w-full divide-y divide-blue-100 text-sm">
                        <thead class="bg-blue-50/80 text-left text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Run</th>
                                    <th class="px-4 py-3 font-semibold">From Email</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 font-semibold">Volume</th>
                                    <th class="px-4 py-3 font-semibold">Progress</th>
                                <th class="px-4 py-3 font-semibold">Export Options</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                            @forelse ($campaigns as $campaign)
                                <tr>
                                    <td class="px-4 py-4">
                                        <p class="font-semibold text-slate-900">{{ $campaign->name ?: 'Run #'.$campaign->id }}</p>
                                        <p class="mt-1 text-sm text-slate-500">{{ $campaign->template?->title ?? 'Template removed' }}</p>
                                        <p class="mt-1 text-sm text-slate-500">{{ $campaign->emailList?->name ?? 'List removed' }}</p>
                                        <button wire:click="selectCampaign({{ $campaign->id }})" type="button" class="mt-3 inline-flex rounded-full border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                            Focus report
                                        </button>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="break-all font-semibold text-slate-900">{{ $campaign->from_address ?: 'No sender recorded' }}</p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $campaignStatusClasses($campaign->status) }}">{{ str($campaign->status)->headline() }}</span>
                                        <p class="mt-3 text-sm text-slate-500">Started {{ optional($campaign->created_at)->format('d M Y, h:i A') ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-slate-600">
                                        <p><span class="font-semibold text-slate-900">{{ number_format($campaign->total) }}</span> total</p>
                                        <p class="mt-1"><span class="font-semibold text-emerald-700">{{ number_format($campaign->sent_recipients_count) }}</span> sent</p>
                                        <p class="mt-1"><span class="font-semibold text-fuchsia-700">{{ number_format($campaign->bounced_recipients_count) }}</span> bounced</p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="h-3 overflow-hidden rounded-full bg-blue-100">
                                            <div class="h-full rounded-full bg-gradient-to-r from-cyan-400 to-blue-600" style="width: {{ $campaign->progress_percentage }}%"></div>
                                        </div>
                                        <p class="mt-2 text-sm font-semibold text-slate-600">{{ $campaign->progress_percentage }}% processed</p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap gap-2">
                                            <button wire:click="exportCampaign({{ $campaign->id }}, 'sent', 'csv')" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                                Sent CSV
                                            </button>
                                            <button wire:click="exportCampaign({{ $campaign->id }}, 'bounced', 'csv')" type="button" class="inline-flex rounded-full border border-fuchsia-200 bg-fuchsia-50 px-3 py-2 text-xs font-semibold text-fuchsia-800 transition hover:border-fuchsia-300 hover:bg-fuchsia-100">
                                                Bounced CSV
                                            </button>
                                            <button wire:click="exportCampaign({{ $campaign->id }}, 'all', 'xlsx')" type="button" class="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-3 py-2 text-xs font-semibold text-cyan-800 transition hover:border-cyan-300 hover:bg-cyan-100">
                                                All XLSX
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-slate-500">No campaign runs found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-table>
                <div class="mt-4">{{ $campaigns?->links() }}</div>
            </x-card>
        @endif

        @if ($campaignPage === 'selected' && $selectedCampaign && $recipientStats)
            <x-card eyebrow="Latest Campaign Snapshot" title="{{ $selectedCampaign->name ?: 'Run #'.$selectedCampaign->id }}" description="{{ $selectedCampaign->template?->title ?? 'Template removed' }}">
                <div class="mb-5 flex flex-wrap gap-2">
                    <button wire:click="exportCampaign({{ $selectedCampaign->id }}, 'sent', 'csv')" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                        Sent CSV
                    </button>
                    <button wire:click="exportCampaign({{ $selectedCampaign->id }}, 'bounced', 'csv')" type="button" class="inline-flex rounded-full border border-fuchsia-200 bg-fuchsia-50 px-3 py-2 text-xs font-semibold text-fuchsia-800 transition hover:border-fuchsia-300 hover:bg-fuchsia-100">
                        Bounced CSV
                    </button>
                    <button wire:click="exportCampaign({{ $selectedCampaign->id }}, 'all', 'xlsx')" type="button" class="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-3 py-2 text-xs font-semibold text-cyan-800 transition hover:border-cyan-300 hover:bg-cyan-100">
                        All XLSX
                    </button>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-[1.25rem] border border-blue-100 bg-blue-50/70 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-blue-600">Total</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($recipientStats['total']) }}</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-emerald-100 bg-emerald-50/80 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-emerald-700">Success</p>
                        <p class="mt-2 text-2xl font-semibold text-emerald-800">{{ number_format($recipientStats['sent']) }}</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-fuchsia-100 bg-fuchsia-50/80 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-fuchsia-700">Bounced</p>
                        <p class="mt-2 text-2xl font-semibold text-fuchsia-800">{{ number_format($recipientStats['bounced']) }}</p>
                    </div>
                </div>
                <div class="mt-5 rounded-[1.25rem] border border-blue-100 bg-white px-4 py-4 text-sm text-slate-600">
                    <p><span class="font-semibold text-slate-900">List:</span> {{ $selectedCampaign->emailList?->name ?? 'List removed' }}</p>
                    <p class="mt-2"><span class="font-semibold text-slate-900">From email:</span> <span class="break-all font-semibold text-blue-700">{{ $selectedCampaign->from_address ?: 'No sender recorded' }}</span></p>
                    <p class="mt-2"><span class="font-semibold text-slate-900">Bounced:</span> {{ number_format($recipientStats['bounced']) }}</p>
                </div>
            </x-card>
        @elseif ($campaignPage === 'selected')
            <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-8 text-center text-sm text-slate-500">No campaign summary is available for the selected brand yet.</div>
        @endif

        @if ($campaignPage === 'recipients' && $selectedCampaign)
            <x-card eyebrow="Recipient Delivery" title="Bounced and Delivery List">
                <div class="flex flex-wrap gap-2">
                    @foreach ($recipientFilters as $filter => $label)
                        <button wire:click="setRecipientStatus('{{ $filter }}')" type="button" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $recipientStatusFilter === $filter ? 'bg-blue-600 text-white shadow-lg shadow-blue-200/70' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
                <div class="mt-4">
                    <input wire:model.live.debounce.300ms="recipientSearch" type="search" placeholder="Search email, name, or response" class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                </div>
                <div class="mt-5">
                    <x-table>
                        <table class="min-w-full divide-y divide-blue-100 text-sm">
                            <thead class="bg-blue-50/80 text-left text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Recipient</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 font-semibold">Response</th>
                                    <th class="px-4 py-3 font-semibold">Bounce Details</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                                @forelse ($recipientLogs as $recipient)
                                    <tr>
                                        <td class="px-4 py-4">
                                            <p class="font-semibold text-slate-900">{{ $recipient->email }}</p>
                                            <p class="mt-1 text-xs text-slate-500">{{ $recipient->contact_name ?: 'Recipient' }}</p>
                                        </td>
                                        <td class="px-4 py-4">
                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $recipient->display_status_classes }}">{{ $recipient->display_status_label }}</span>
                                            <p class="mt-2 text-xs text-slate-500">{{ optional($recipient->last_attempt_at ?: $recipient->sent_at)->format('d M Y, h:i A') ?? '-' }}</p>
                                        </td>
                                        <td class="px-4 py-4 text-slate-600">
                                            <p class="max-w-xl break-words">{{ $recipient->response ?: '-' }}</p>
                                        </td>
                                        <td class="px-4 py-4 text-slate-600">
                                            <p>{{ $recipient->bounce_type ? str($recipient->bounce_type)->headline() : '-' }}</p>
                                            <p class="mt-1 max-w-xl break-words text-xs text-slate-500">{{ $recipient->bounce_reason ?: $recipient->diagnostic_code ?: '' }}</p>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">No recipients found for this view.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </x-table>
                    <div class="mt-4">{{ $recipientLogs?->links() }}</div>
                </div>
            </x-card>
        @endif
    @endif

    @if ($section === 'unsubscribed')
        <x-card title="Unsubscribe Summary">
            <div class="flex flex-wrap items-center gap-2 text-sm">
                @if ($selectedCompany)
                    <span class="inline-flex rounded-full bg-blue-50 px-4 py-2 font-semibold text-blue-700 ring-1 ring-blue-100">
                        Brand: {{ $selectedCompany->company_name ?: $selectedCompany->name }}
                    </span>
                @endif
                @if ($client->account_companies_count > 1)
                    <a href="{{ route('admin.clients.show', ['clientId' => $clientId, 'section' => 'companies']) }}" class="inline-flex rounded-full border border-blue-200 bg-white px-4 py-2 font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                        Change brand
                    </a>
                @endif
            </div>
            <div class="mt-5">
                <input wire:model.live.debounce.300ms="unsubscribeSearch" type="search" placeholder="Search unsubscribed email or template" class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
            </div>
            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                <div class="rounded-[1.25rem] border border-rose-100 bg-rose-50/80 px-4 py-4">
                    <p class="text-xs uppercase tracking-[0.22em] text-rose-700">Total Unsubscribed</p>
                    <p class="mt-2 text-2xl font-semibold text-rose-800">{{ number_format($unsubscribeSummary['total'] ?? 0) }}</p>
                </div>
                <div class="rounded-[1.25rem] border border-blue-100 bg-blue-50/70 px-4 py-4">
                    <p class="text-xs uppercase tracking-[0.22em] text-blue-600">Unique Emails</p>
                    <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($unsubscribeSummary['unique_emails'] ?? 0) }}</p>
                </div>
                <div class="rounded-[1.25rem] border border-amber-100 bg-amber-50/80 px-4 py-4">
                    <p class="text-xs uppercase tracking-[0.22em] text-amber-700">Removed Lists</p>
                    <p class="mt-2 text-2xl font-semibold text-amber-800">{{ number_format($unsubscribeSummary['removed_lists_total'] ?? 0) }}</p>
                </div>
            </div>

            <div class="mt-6">
                <x-table>
                    <table class="min-w-full divide-y divide-blue-100 text-sm">
                        <thead class="bg-blue-50/80 text-left text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Email</th>
                                <th class="px-4 py-3 font-semibold">Template</th>
                                <th class="px-4 py-3 font-semibold">Removed Lists</th>
                                <th class="px-4 py-3 font-semibold">Unsubscribed At</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                            @forelse ($unsubscribes as $unsubscribe)
                                <tr>
                                    <td class="px-4 py-4">
                                        <p class="font-semibold text-slate-900">{{ $unsubscribe->email }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $unsubscribe->company?->company_name ?: $unsubscribe->company?->name }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-slate-600">
                                        <p>{{ $unsubscribe->template?->title ?? 'Template removed' }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-slate-600">
                                        <p>{{ number_format((int) ($unsubscribe->removed_lists_count ?? 0)) }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-slate-600">
                                        <p>{{ optional($unsubscribe->unsubscribed_at)->format('d M Y, h:i A') ?? '-' }}</p>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-slate-500">No unsubscribe records found for this brand.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-table>
                <div class="mt-4">{{ $unsubscribes?->links() }}</div>
            </div>
        </x-card>
    @endif

    @if ($showWorkspaceBrandModal)
        @teleport('body')
            <div class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/45 px-4 py-6">
                <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-[1.5rem] border border-blue-100 bg-white p-6 shadow-2xl shadow-blue-950/20">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">
                                {{ $workspaceBrandModalMode === 'edit' ? 'Edit Brand' : 'Create Brand' }}
                            </p>
                            <h3 class="mt-2 text-2xl font-bold text-slate-950">
                                {{ $workspaceBrandModalMode === 'edit' ? ($workspaceBrandName ?: 'Edit brand') : 'New brand' }}
                            </h3>
                        </div>
                        <button wire:click="closeWorkspaceBrandModal" type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18" />
                            </svg>
                        </button>
                    </div>

                    <div class="mt-5 space-y-5">
                        <div class="grid gap-4 md:grid-cols-2">
                            <label class="space-y-2 text-sm font-medium text-slate-700">
                                <span>Brand name</span>
                                <input wire:model.live="workspaceBrandName" type="text" class="w-full rounded-[1.1rem] border border-blue-200 bg-blue-50/60 px-4 py-3 outline-none focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                                @error('workspaceBrandName') <span class="block text-sm text-rose-600">{{ $message }}</span> @enderror
                            </label>
                            <label class="space-y-2 text-sm font-medium text-slate-700">
                                <span>Domain name</span>
                                <input wire:model.live="workspaceBrandDomain" type="text" placeholder="antzmedia.com" class="w-full rounded-[1.1rem] border border-blue-200 bg-blue-50/60 px-4 py-3 outline-none focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                                @error('workspaceBrandDomain') <span class="block text-sm text-rose-600">{{ $message }}</span> @enderror
                            </label>
                        </div>

                        <div class="rounded-[1.25rem] border border-blue-100 bg-white p-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">From Emails</p>
                                <button wire:click.prevent="addWorkspaceBrandFromEmail" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">
                                    Add email
                                </button>
                            </div>
                            <div class="mt-4 space-y-3">
                                @foreach ($workspaceBrandFromEmailNames as $index => $value)
                                    <div class="flex items-center gap-3">
                                        <div class="flex-1">
                                            <div class="flex items-center rounded-[1.1rem] border border-blue-200 bg-blue-50/60 px-4">
                                                <input wire:model.live="workspaceBrandFromEmailNames.{{ $index }}" type="text" class="w-full border-0 bg-transparent px-0 py-3 outline-none focus:ring-0" placeholder="support">
                                                @if (filled($workspaceBrandDomain))
                                                    <span class="shrink-0 text-sm text-slate-500">&#64;{{ trim($workspaceBrandDomain) }}</span>
                                                @endif
                                            </div>
                                            @error('workspaceBrandFromEmailNames.'.$index) <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
                                        </div>
                                        <button wire:click.prevent="removeWorkspaceBrandFromEmail({{ $index }})" type="button" class="inline-flex rounded-full border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-600 transition hover:border-rose-400 hover:text-rose-700">
                                            Remove
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button wire:click="closeWorkspaceBrandModal" type="button" class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            Cancel
                        </button>
                        <button wire:click="saveWorkspaceBrand" wire:loading.attr="disabled" wire:target="saveWorkspaceBrand" type="button" class="inline-flex min-w-[120px] items-center justify-center rounded-full bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-wait disabled:opacity-70">
                            <span wire:loading.remove wire:target="saveWorkspaceBrand">{{ $workspaceBrandModalMode === 'edit' ? 'Save brand' : 'Create brand' }}</span>
                            <span wire:loading wire:target="saveWorkspaceBrand">Saving</span>
                        </button>
                    </div>
                </div>
            </div>
        @endteleport
    @endif

</div>
