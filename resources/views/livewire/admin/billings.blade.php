<div class="space-y-6">
    @if ($selectedClient)
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Client Billings</p>
                <h1 class="mt-2 text-3xl font-bold text-slate-950">{{ $selectedClient->organization ?: $selectedClient->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $selectedClient->email }}</p>
            </div>
            <a href="{{ route('admin.clients') }}" class="rounded-full border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-50">
                Back to clients
            </a>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-card eyebrow="Current Credits" title="{{ number_format($summary['current_credits']) }}" />
        <x-card eyebrow="Campaign Credits Used" title="{{ number_format($summary['used_credits']) }}" />
        <x-card eyebrow="Sent Emails" title="{{ number_format($summary['sent']) }}" />
        <x-card eyebrow="Campaigns" title="{{ number_format($summary['campaigns']) }}" />
    </div>

    <x-card>
        <div class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Billings</p>
                <h3 class="mt-2 font-display text-xl font-bold text-slate-900">{{ $selectedClient ? 'Client campaign credit usage' : 'Campaign credit usage' }}</h3>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <label class="sr-only" for="admin-billing-search">Search billings</label>
                <input id="admin-billing-search" wire:model.live.debounce.300ms="search" type="text" placeholder="Search client, campaign, template, or email"
                    class="rounded-[1.1rem] border border-blue-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-100 sm:min-w-80">
                <select wire:model.live="statusFilter" class="rounded-[1.1rem] border border-blue-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-100">
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="overflow-hidden rounded-[1.2rem] border border-blue-100">
            <table class="min-w-full divide-y divide-blue-100 text-sm">
                <thead class="bg-blue-50 text-left text-xs font-semibold uppercase tracking-[0.18em] text-blue-700">
                    <tr>
                        <th class="px-4 py-3">Campaign</th>
                        <th class="px-4 py-3">Client</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Delivery</th>
                        <th class="px-4 py-3">Before Credits</th>
                        <th class="px-4 py-3">Used Credits</th>
                        <th class="px-4 py-3">After Credits</th>
                        <th class="px-4 py-3">Dates</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 bg-white align-top">
                    @forelse ($campaigns as $campaign)
                        @php($account = $campaign->client?->account)
                        <tr>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-900">{{ $this->campaignLabel($campaign) }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $campaign->template?->title ?? 'Template removed' }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ $campaign->emailList?->name ?? 'Multiple lists or list removed' }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                <p class="font-semibold text-slate-900">{{ $account?->organization ?: $account?->name ?: '-' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $account?->email ?? '-' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ number_format((int) ($account?->credits ?? 0)) }} current credits</p>
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $this->statusClasses($campaign->status) }}">{{ str($campaign->status)->headline() }}</span>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                <p><span class="font-semibold text-emerald-700">{{ number_format((int) $campaign->sent_recipients_count) }}</span> sent</p>
                                <p class="mt-1"><span class="font-semibold text-fuchsia-700">{{ number_format((int) $campaign->bounced_recipients_count) }}</span> bounced</p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="text-lg font-bold text-slate-950">{{ number_format((int) ($campaign->credit_balance_before_display ?? 0)) }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="text-xl font-bold text-slate-950">-{{ number_format((int) ($campaign->credits_deducted_count ?? 0)) }}</p>
                                <p class="mt-1 text-xs text-slate-500">1 credit per sent email</p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="text-lg font-bold text-slate-950">{{ number_format((int) ($campaign->credit_balance_after_display ?? 0)) }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                <p>Started: {{ $campaign->last_started_at?->format('d M Y, h:i A') ?? '-' }}</p>
                                <p class="mt-1">Finished: {{ $campaign->last_finished_at?->format('d M Y, h:i A') ?? '-' }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-500">No campaign billing data yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $campaigns->links() }}</div>
    </x-card>
</div>
