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

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Clients</p>
            <h1 class="mt-2 text-3xl font-bold text-slate-950">Client Workspaces</h1>
        </div>
        <button wire:click="openCreateClientModal" type="button" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:bg-blue-700">
            Add client
        </button>
    </div>

    <x-card title="Client Workspace Filters">
        <div class="grid gap-4 xl:grid-cols-[1.4fr_repeat(2,minmax(0,1fr))]">
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Search</span>
                <input wire:model.live="search" type="text" placeholder="Brand, organization, owner, or email"
                    class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
            </label>
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Status</span>
                <select wire:model.live="statusFilter"
                    class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="suspended">Suspended</option>
                </select>
            </label>
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Plan</span>
                <select wire:model.live="planFilter"
                    class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                    <option value="">All plans</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </x-card>

    <div class="space-y-4 lg:hidden">
        @forelse ($clients as $client)
            @php
                $statusClasses = $client->status === 'active'
                    ? 'bg-emerald-100 text-emerald-700'
                    : 'bg-rose-100 text-rose-700';
                $workspaceUrl = (int) ($client->account_companies_count ?? 0) === 1 && filled($client->first_account_company_id)
                    ? route('admin.clients.show', ['clientId' => $client->id, 'section' => 'audience', 'audiencePage' => 'contacts', 'company' => $client->first_account_company_id])
                    : route('admin.clients.show', ['clientId' => $client->id, 'section' => 'companies']);
            @endphp
            <div class="rounded-[1.4rem] border border-blue-100 bg-white/90 px-4 py-4 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $client->company_name ?: $client->name }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $client->organization ?: $client->name }} ({{ $client->email }})</p>
                    </div>
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">{{ str($client->status ?: 'active')->headline() }}</span>
                </div>

                <div class="mt-4 grid gap-3 text-sm text-slate-600 sm:grid-cols-2">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Plan & SMTP</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $client->plan?->name ?? 'No plan' }}</p>
                        @if ($globalSmtp)
                            <p class="mt-1 text-xs font-medium text-emerald-600">SMTP: {{ $globalSmtp->host }}:{{ $globalSmtp->port }}</p>
                        @else
                            <p class="mt-1 text-xs text-amber-600 italic">No SMTP configured</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Credits</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ number_format($client->credits) }}</p>
                        <p class="mt-1 text-xs {{ $client->credits < 500 ? 'text-rose-600' : 'text-slate-400' }}">
                            {{ $client->credits < 500 ? 'Critically low' : 'Healthy balance' }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 flex flex-col gap-2 text-sm font-semibold sm:flex-row sm:flex-wrap">
                    <button wire:click="previewClient({{ $client->id }})" type="button"
                        class="inline-flex items-center justify-center gap-1.5 rounded-full border border-blue-200 bg-white px-4 py-2.5 text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12 18 18.75 12 18.75 2.25 12 2.25 12Z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                        View client
                    </button>
                    <button wire:click="openEditClientModal({{ $client->id }})" type="button"
                        class="inline-flex items-center justify-center gap-1.5 rounded-full border border-blue-200 bg-white px-4 py-2.5 text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                        Edit client
                    </button>
                    <a href="{{ $workspaceUrl }}"
                        class="inline-flex items-center justify-center gap-1.5 rounded-full border border-blue-200 bg-blue-600 px-4 py-2.5 text-white transition hover:bg-blue-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12 18 18.75 12 18.75 2.25 12 2.25 12Z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                        Inspect workspace
                    </a>
                    <button wire:click="openCreditModal({{ $client->id }})" type="button"
                        class="inline-flex items-center justify-center gap-1.5 rounded-full border border-blue-200 bg-white px-4 py-2.5 text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                        </svg>
                        Add Credits
                    </button>
                    <button wire:click="openAddBrandModal({{ $client->id }})" type="button"
                        class="inline-flex items-center justify-center gap-1.5 rounded-full border border-blue-200 bg-white px-4 py-2.5 text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                        Add Brand
                    </button>
                    <a href="{{ route('admin.clients.billings', $client->id) }}"
                        class="inline-flex items-center justify-center gap-1.5 rounded-full border border-blue-200 bg-white px-4 py-2.5 text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                        Billings
                    </a>
                    <button wire:click="toggleStatus({{ $client->id }})" data-confirm="{{ $client->status === 'active' ? 'Suspend this client account?' : 'Activate this client account?' }}" type="button"
                        class="inline-flex items-center justify-center rounded-full border px-4 py-2.5 transition {{ $client->status === 'active' ? 'border-rose-200 text-rose-600 hover:bg-rose-50' : 'border-emerald-200 text-emerald-600 hover:bg-emerald-50' }}">
                        {{ $client->status === 'active' ? 'Suspend' : 'Activate' }}
                    </button>
                </div>
            </div>
        @empty
            <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-8 text-center text-sm text-slate-500">No clients identified.</div>
        @endforelse
    </div>

    <div class="hidden lg:block">
        <x-table>
            <table class="min-w-full divide-y divide-blue-100 text-sm">
                <thead class="bg-blue-50/80 text-left text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Brand / Organization</th>
                        <th class="px-4 py-3 font-semibold">Plan & SMTP</th>
                        <th class="px-4 py-3 font-semibold">Credits</th>
                        <th class="px-4 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                    @forelse ($clients as $client)
                        @php
                            $statusClasses = $client->status === 'active'
                                ? 'bg-emerald-100 text-emerald-700'
                                : 'bg-rose-100 text-rose-700';
                            $workspaceUrl = (int) ($client->account_companies_count ?? 0) === 1 && filled($client->first_account_company_id)
                                ? route('admin.clients.show', ['clientId' => $client->id, 'section' => 'audience', 'audiencePage' => 'contacts', 'company' => $client->first_account_company_id])
                                : route('admin.clients.show', ['clientId' => $client->id, 'section' => 'companies']);
                        @endphp
                        <tr>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-semibold text-slate-900">{{ $client->company_name ?: $client->name }}</p>
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">{{ str($client->status ?: 'active')->headline() }}</span>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">{{ $client->organization ?: $client->name }} ({{ $client->email }})</p>
                                <p class="mt-1 text-xs font-semibold text-blue-600">{{ number_format($client->account_companies_count) }} brands inside this account</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                <p class="font-semibold text-slate-900">{{ $client->plan?->name ?? 'No plan' }}</p>
                                @if ($globalSmtp)
                                    <p class="mt-1 text-xs font-medium text-emerald-600">{{ $globalSmtp->host }}:{{ $globalSmtp->port }}</p>
                                @else
                                    <p class="mt-1 text-xs text-amber-600 italic">No SMTP configured</p>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                <p class="font-semibold text-slate-900">{{ number_format($client->credits) }}</p>
                                <p class="mt-1 text-xs {{ $client->credits < 500 ? 'text-rose-600' : 'text-slate-400' }}">
                                    {{ $client->credits < 500 ? 'Critically low' : 'Healthy balance' }}
                                </p>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-2 text-xs font-semibold">
                                    <button wire:click="previewClient({{ $client->id }})" type="button"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-white px-3 py-2 text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12 18 18.75 12 18.75 2.25 12 2.25 12Z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                        </svg>
                                        View client
                                    </button>
                                    <button wire:click="openEditClientModal({{ $client->id }})" type="button"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-white px-3 py-2 text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                        Edit client
                                    </button>
                                    <a href="{{ $workspaceUrl }}"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-600 px-3 py-2 text-white transition hover:bg-blue-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12 18 18.75 12 18.75 2.25 12 2.25 12Z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                        </svg>
                                        Inspect workspace
                                    </a>
                                    <button wire:click="openCreditModal({{ $client->id }})" type="button"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-white px-3 py-2 text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                                        </svg>
                                        Add Credits
                                    </button>
                                    <button wire:click="openAddBrandModal({{ $client->id }})" type="button"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-white px-3 py-2 text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                        Add Brand
                                    </button>
                                    <a href="{{ route('admin.clients.billings', $client->id) }}"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-white px-3 py-2 text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                        Billings
                                    </a>
                                    <button wire:click="toggleStatus({{ $client->id }})" data-confirm="{{ $client->status === 'active' ? 'Suspend this client account?' : 'Activate this client account?' }}" type="button"
                                        class="inline-flex items-center rounded-full border px-4 py-2 transition {{ $client->status === 'active' ? 'border-rose-200 text-rose-600 hover:bg-rose-50' : 'border-emerald-200 text-emerald-600 hover:bg-emerald-50' }}">
                                        {{ $client->status === 'active' ? 'Suspend' : 'Activate' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-500">No clients identified.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-table>
    </div>

    <div class="mt-4">
        {{ $clients->links() }}
    </div>

    @if ($showClientPreview)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 px-4 py-6" wire:click.self="closeClientPreview">
            <div class="w-full max-w-2xl rounded-[2rem] border border-blue-100 bg-white p-6 shadow-2xl shadow-blue-950/20">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Client View</p>
                        <h2 class="mt-2 text-3xl font-semibold text-slate-950">{{ $clientPreview['name'] ?? '-' }}</h2>
                    </div>
                    <button wire:click="closeClientPreview" type="button" class="rounded-full border border-blue-100 px-3 py-2 text-sm font-semibold text-slate-500 transition hover:border-blue-200 hover:text-slate-900">
                        Close
                    </button>
                </div>

                <div class="mt-6 grid gap-4 md:grid-cols-2">
                    <div class="rounded-[1.6rem] border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Client Name</p>
                        <p class="mt-2 text-base font-medium text-slate-950">{{ $clientPreview['name'] ?? '-' }}</p>
                    </div>
                    <div class="rounded-[1.6rem] border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Organization</p>
                        <p class="mt-2 text-base font-medium text-slate-950">{{ $clientPreview['organization'] ?: '-' }}</p>
                    </div>
                    <div class="rounded-[1.6rem] border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Email</p>
                        <p class="mt-2 break-all text-base font-medium text-slate-950">{{ $clientPreview['email'] ?? '-' }}</p>
                    </div>
                    <div class="rounded-[1.6rem] border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Phone</p>
                        <p class="mt-2 text-base font-medium text-slate-950">{{ $clientPreview['phone'] ?: '-' }}</p>
                    </div>
                    <div class="rounded-[1.6rem] border border-slate-200 bg-slate-50 px-4 py-4 md:col-span-2">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">GST Number</p>
                        <p class="mt-2 text-base font-medium text-slate-950">{{ $clientPreview['gst_number'] ?: '-' }}</p>
                    </div>
                </div>

                <div class="mt-4 rounded-[1.6rem] border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Address</p>
                    <p class="mt-2 whitespace-pre-line text-base font-medium text-slate-950">{{ $clientPreview['address'] ?: '-' }}</p>
                </div>
            </div>
        </div>
    @endif

    @if ($showBrandModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 px-4 py-6" wire:click.self="closeBrandModal">
            <div class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-[1.5rem] border border-blue-100 bg-white p-6 shadow-2xl shadow-blue-950/20 [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">
                            {{ $brandModalMode === 'client' ? 'Add Client' : ($brandModalMode === 'edit-client' ? 'Edit Client' : 'Add Brand') }}
                        </p>
                        <h3 class="mt-2 text-2xl font-bold text-slate-950">
                            {{ $brandModalMode === 'client' ? 'Create client' : ($brandModalMode === 'edit-client' ? 'Edit '.($editingClient?->organization ?: $editingClient?->name) : 'Add brand to '.($brandModalClient?->organization ?: $brandModalClient?->name)) }}
                        </h3>
                    </div>
                    <button wire:click="closeBrandModal" type="button" class="rounded-full border border-blue-100 px-3 py-2 text-sm font-semibold text-slate-500 transition hover:border-blue-200 hover:text-slate-900">
                        Close
                    </button>
                </div>

                <form wire:submit="{{ $brandModalMode === 'client' ? 'saveClient' : ($brandModalMode === 'edit-client' ? 'updateClient' : 'saveBrandForClient') }}" class="mt-6 space-y-5">
                    @if ($brandModalMode === 'client' || $brandModalMode === 'edit-client')
                        <div class="rounded-[1.25rem] border border-blue-100 bg-blue-50/40 p-4">
                            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Client Details</p>
                            <div class="mt-4 grid gap-4 md:grid-cols-2">
                                <label class="space-y-2 text-sm font-medium text-slate-700">
                                    <span>Client name</span>
                                    <input wire:model.live="clientName" type="text" class="w-full rounded-[1.1rem] border border-blue-200 bg-white px-4 py-3 outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-200">
                                    @error('clientName') <span class="block text-sm text-rose-600">{{ $message }}</span> @enderror
                                </label>
                                <label class="space-y-2 text-sm font-medium text-slate-700">
                                    <span>Organization</span>
                                    <input wire:model.live="clientOrganization" type="text" class="w-full rounded-[1.1rem] border border-blue-200 bg-white px-4 py-3 outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-200">
                                    @error('clientOrganization') <span class="block text-sm text-rose-600">{{ $message }}</span> @enderror
                                </label>
                                <label class="space-y-2 text-sm font-medium text-slate-700">
                                    <span>Email</span>
                                    <input wire:model.live="clientEmail" type="email" class="w-full rounded-[1.1rem] border border-blue-200 bg-white px-4 py-3 outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-200">
                                    @error('clientEmail') <span class="block text-sm text-rose-600">{{ $message }}</span> @enderror
                                </label>
                                <label class="space-y-2 text-sm font-medium text-slate-700">
                                    <span>Phone</span>
                                    <input wire:model.live="clientPhone" type="text" class="w-full rounded-[1.1rem] border border-blue-200 bg-white px-4 py-3 outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-200">
                                    @error('clientPhone') <span class="block text-sm text-rose-600">{{ $message }}</span> @enderror
                                </label>
                                <div class="rounded-[1.1rem] border border-blue-100 bg-blue-50/60 px-4 py-3 text-sm text-blue-800 md:col-span-2">
                                    Client passwords are created by the client from the login page. After saving this client, ask them to use Create password or Forgot password with their email OTP.
                                </div>
                                <label class="space-y-2 text-sm font-medium text-slate-700">
                                    <span>GST number</span>
                                    <input wire:model.live="clientGstNumber" type="text" class="w-full rounded-[1.1rem] border border-blue-200 bg-white px-4 py-3 outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-200">
                                    @error('clientGstNumber') <span class="block text-sm text-rose-600">{{ $message }}</span> @enderror
                                </label>
                                <label class="space-y-2 text-sm font-medium text-slate-700 md:col-span-2">
                                    <span>Address</span>
                                    <textarea wire:model.live="clientAddress" rows="3" class="w-full rounded-[1.1rem] border border-blue-200 bg-white px-4 py-3 outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-200"></textarea>
                                    @error('clientAddress') <span class="block text-sm text-rose-600">{{ $message }}</span> @enderror
                                </label>
                            </div>
                        </div>
                    @endif

                    @if ($brandModalMode === 'brand')
                    <div class="rounded-[1.25rem] border border-blue-100 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Brand Details</p>
                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            <label class="space-y-2 text-sm font-medium text-slate-700">
                                <span>Brand name</span>
                                <input wire:model.live="brandName" type="text" class="w-full rounded-[1.1rem] border border-blue-200 bg-blue-50/60 px-4 py-3 outline-none focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                                @error('brandName') <span class="block text-sm text-rose-600">{{ $message }}</span> @enderror
                            </label>
                            <label class="space-y-2 text-sm font-medium text-slate-700">
                                <span>Domain name</span>
                                <input wire:model.live="brandDomain" type="text" placeholder="example.com" class="w-full rounded-[1.1rem] border border-blue-200 bg-blue-50/60 px-4 py-3 outline-none focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                                @error('brandDomain') <span class="block text-sm text-rose-600">{{ $message }}</span> @enderror
                            </label>
                        </div>

                        <div class="mt-4 space-y-3">
                            <label class="text-sm font-medium text-slate-700">From Emails</label>
                            @foreach ($brandFromEmailNames as $index => $value)
                                <div class="flex items-center gap-3">
                                    <div class="flex-1">
                                        <div class="flex items-center rounded-[1.1rem] border border-blue-200 bg-blue-50/60 px-4">
                                            <input wire:model.live="brandFromEmailNames.{{ $index }}" type="text" class="w-full border-0 bg-transparent px-0 py-3 outline-none focus:ring-0" placeholder="support">
                                            @if (filled($brandDomain))
                                                <span class="shrink-0 text-sm text-slate-500">&#64;{{ trim($brandDomain) }}</span>
                                            @endif
                                        </div>
                                        @error('brandFromEmailNames.'.$index) <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
                                    </div>
                                    <button wire:click.prevent="removeBrandFromEmail({{ $index }})" type="button" class="inline-flex rounded-full border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-600 transition hover:border-rose-400 hover:text-rose-700">
                                        Remove
                                    </button>
                                </div>
                            @endforeach
                            <div class="flex justify-end border-t border-blue-50 pt-3">
                                <button wire:click.prevent="addBrandFromEmail" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">
                                    Add email
                                </button>
                            </div>
                        </div>
                    </div>
                    @endif

                    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button wire:click="closeBrandModal" type="button" class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            Cancel
                        </button>
                        <button type="submit" wire:loading.attr="disabled" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60">
                            {{ $brandModalMode === 'client' ? 'Create client' : ($brandModalMode === 'edit-client' ? 'Save client' : 'Save brand') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showCreditModal && $creditModalClient)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 px-4 py-6" wire:click.self="closeCreditModal">
            <div class="w-full max-w-md rounded-[1.5rem] border border-blue-100 bg-white p-6 shadow-2xl shadow-blue-950/20">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Add Credits</p>
                        <h3 class="mt-2 text-2xl font-bold text-slate-950">{{ $creditModalClient->organization ?: $creditModalClient->name }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $creditModalClient->email }}</p>
                    </div>
                    <button wire:click="closeCreditModal" type="button" class="rounded-full border border-blue-100 px-3 py-2 text-sm font-semibold text-slate-500 transition hover:border-blue-200 hover:text-slate-900">
                        Close
                    </button>
                </div>

                <div class="mt-5 space-y-4">
                    <label class="block space-y-2 text-sm font-medium text-slate-700">
                        <span>Credits</span>
                        <select wire:model.live="creditOption"
                            class="w-full rounded-[1.1rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                            @foreach ($creditOptions as $creditOptionKey => $creditOption)
                                <option value="{{ $creditOptionKey }}">{{ $creditOption['label'] }}</option>
                            @endforeach
                        </select>
                        @error('creditOption') <span class="block text-sm text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="inline-flex w-full items-center justify-between gap-3 rounded-[1.1rem] border border-blue-100 bg-blue-50/60 px-4 py-3 text-sm font-semibold text-slate-700 {{ $creditSummary['free'] ? 'opacity-60' : '' }}">
                        <span>Include GST 18%</span>
                        <input wire:model.live="creditIncludeGst" type="checkbox" @disabled($creditSummary['free']) class="rounded border-blue-300 text-blue-600 focus:ring-blue-200">
                    </label>

                    <div class="space-y-3 rounded-[1.2rem] border border-blue-100 bg-white px-4 py-4 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">Credits</span>
                            <span class="font-semibold text-slate-950">{{ number_format($creditSummary['credits']) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">Base amount</span>
                            <span class="font-semibold text-slate-950">Rs {{ number_format($creditSummary['subtotal'], 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">GST</span>
                            <span class="font-semibold text-slate-950">Rs {{ number_format($creditSummary['gst'], 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-blue-50 px-3 py-2">
                            <span class="font-semibold text-blue-700">Paid amount</span>
                            <span class="font-bold text-blue-900">Rs {{ number_format($creditSummary['total'], 2) }}</span>
                        </div>
                        @if ($creditSummary['free'])
                            <p class="rounded-xl bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">Free credit grant. Client credits increase, billing amount stays zero.</p>
                        @endif
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button wire:click="closeCreditModal" type="button" class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Cancel
                    </button>
                    <button wire:click="grantCredits" wire:loading.attr="disabled" wire:target="grantCredits" type="button"
                        class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60">
                        <span wire:loading.remove wire:target="grantCredits">Save credits</span>
                        <span wire:loading wire:target="grantCredits">Saving</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
