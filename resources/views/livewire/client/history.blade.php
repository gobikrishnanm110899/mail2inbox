<div class="space-y-8">
    @if (session('success'))
        <div class="rounded-[1.5rem] border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-700 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-[1.5rem] border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-700 shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    @if ($selectedList)
        <div class="flex flex-col gap-3 rounded-[1.6rem] border border-blue-200 bg-blue-50/80 px-5 py-4 text-sm text-blue-900 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Focused List</p>
                <p class="mt-1 font-semibold">Showing audience exports for {{ $selectedList->name }} only.</p>
            </div>
            <button wire:click="clearReportFilters" type="button" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-100">
                Clear filters
            </button>
        </div>
    @endif

    @if ($selectedCampaign)
        <div class="flex flex-col gap-3 rounded-[1.6rem] border border-cyan-200 bg-cyan-50/80 px-5 py-4 text-sm text-cyan-900 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-cyan-700">Focused Campaign</p>
                <p class="mt-1 font-semibold">Showing campaign exports for {{ $this->campaignLabel($selectedCampaign) }} only.</p>
                <p class="mt-1 text-xs text-cyan-800">From email: {{ $selectedCampaign->from_address ?: 'No sender recorded' }}</p>
            </div>
            <button wire:click="clearReportFilters" type="button" class="inline-flex items-center justify-center rounded-full border border-cyan-200 bg-white px-4 py-2 text-sm font-semibold text-cyan-700 transition hover:border-cyan-300 hover:bg-cyan-100">
                Clear filters
            </button>
        </div>
    @endif

    <div class="flex flex-wrap gap-3">
        <button wire:click="setHistorySection('campaigns')" type="button" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $historySection === 'campaigns' ? 'bg-gradient-to-r from-blue-600 to-cyan-500 text-white shadow-lg shadow-blue-200/70' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">
            Campaign Exports
        </button>
        <button wire:click="setHistorySection('recipients')" type="button" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $historySection === 'recipients' ? 'bg-slate-900 text-white shadow-lg shadow-slate-200/70' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
            Recipient History
        </button>
        <button wire:click="setHistorySection('audience')" type="button" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $historySection === 'audience' ? 'bg-gradient-to-r from-blue-600 to-cyan-500 text-white shadow-lg shadow-blue-200/70' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">
            Audience Exports
        </button>
    </div>

    @if ($historySection === 'audience')
    <x-card eyebrow="Exports" title="Audience Exports">
        <x-table>
            <table class="min-w-full divide-y divide-blue-100 text-sm">
                <thead class="bg-blue-50/80 text-left text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">List</th>
                        <th class="px-4 py-3 font-semibold">Brand</th>
                        <th class="px-4 py-3 font-semibold">Imported File</th>
                        <th class="px-4 py-3 font-semibold">Counts</th>
                        <th class="px-4 py-3 font-semibold">Latest Run</th>
                        <th class="px-4 py-3 font-semibold">Export Options</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                    @forelse ($lists as $list)
                        <tr>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-900">{{ $list->name }}</p>
                                <button wire:click="focusList({{ $list->id }})" type="button" class="mt-2 inline-flex rounded-full border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                    Focus report
                                </button>
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ $list->company?->name ?? '-' }}</td>
                            <td class="px-4 py-4 text-slate-600">
                                <p>{{ $list->source_label }}</p>
                                <p class="mt-1 text-xs text-slate-400">Imported {{ optional($list->last_imported_at)->format('d M Y, h:i A') ?: 'Not imported yet' }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                <p><span class="font-semibold text-slate-900">{{ number_format($list->valid_count) }}</span> valid counted</p>
                                <p class="mt-1"><span class="font-semibold text-slate-900">{{ number_format($list->invalid_count) }}</span> invalid counted</p>
                                <p class="mt-1 text-xs text-slate-400">Stored invalid exports: {{ number_format($list->exportable_invalid_count) }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                @if ($list->latestCampaign)
                                    <p class="font-semibold text-slate-900">{{ $this->campaignLabel($list->latestCampaign) }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $list->latestCampaign->template?->title ?? 'Template removed' }}</p>
                                    <p class="mt-1 break-all text-xs font-semibold text-blue-700">{{ $list->latestCampaign->from_address ?: 'No sender recorded' }}</p>
                                @else
                                    <p>No campaign yet.</p>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <button wire:click="exportListContacts({{ $list->id }}, 'valid', 'csv')" type="button" class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-100">
                                        Valid CSV
                                    </button>
                                    <button wire:click="exportListContacts({{ $list->id }}, 'invalid', 'csv')" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                        Invalid CSV
                                    </button>
                                    <button wire:click="exportListContacts({{ $list->id }}, 'all', 'xlsx')" type="button" class="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-3 py-2 text-xs font-semibold text-cyan-700 transition hover:border-cyan-300 hover:bg-cyan-100">
                                        All XLSX
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">No lists are available for export yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-table>

        <div class="mt-4">{{ $lists->links() }}</div>
    </x-card>
    @endif

    @if ($historySection === 'campaigns')
    <x-card eyebrow="Exports" title="Campaign Exports">
        <x-table>
            <table class="min-w-full divide-y divide-blue-100 text-sm">
                <thead class="bg-blue-50/80 text-left text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Campaign</th>
                        <th class="px-4 py-3 font-semibold">Brand</th>
                        <th class="px-4 py-3 font-semibold">From Email</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Volume</th>
                        <th class="px-4 py-3 font-semibold">Progress</th>
                        <th class="px-4 py-3 font-semibold">Export Options</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                    @forelse ($campaigns as $campaign)
                        @php
                            $campaignClasses = match ($campaign->status) {
                                \App\Models\EmailCampaign::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-700',
                                \App\Models\EmailCampaign::STATUS_COMPLETED_WITH_ERRORS => 'bg-amber-100 text-amber-700',
                                \App\Models\EmailCampaign::STATUS_FAILED => 'bg-rose-100 text-rose-700',
                                \App\Models\EmailCampaign::STATUS_PAUSED => 'bg-sky-100 text-sky-700',
                                default => 'bg-blue-100 text-blue-700',
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-900">{{ $this->campaignLabel($campaign) }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $campaign->template?->title ?? 'Template removed' }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ $campaign->emailList?->name ?? 'List removed' }}</p>
                                <button wire:click="focusCampaign({{ $campaign->id }})" type="button" class="mt-2 inline-flex rounded-full border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                    Focus report
                                </button>
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ $campaign->client?->name ?? '-' }}</td>
                            <td class="px-4 py-4">
                                <p class="break-all font-semibold text-slate-900">{{ $campaign->from_address ?: 'No sender recorded' }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $campaignClasses }}">{{ str($campaign->status)->headline() }}</span>
                                <p class="mt-2 text-xs text-slate-400">Started {{ optional($campaign->last_started_at)->format('d M Y, h:i A') ?: 'Not started' }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                <p><span class="font-semibold text-slate-900">{{ number_format(max($campaign->total, $campaign->sent_recipients_count + $campaign->pending_recipients_count + $campaign->failed_recipients_count)) }}</span> total</p>
                                <p class="mt-1"><span class="font-semibold text-emerald-700">{{ number_format($campaign->sent_recipients_count) }}</span> sent</p>
                                <p class="mt-1"><span class="font-semibold text-rose-700">{{ number_format($campaign->failed_recipients_count) }}</span> failed</p>
                            </td>
                            <td class="px-4 py-4">
                                <div class="h-2.5 overflow-hidden rounded-full bg-blue-100">
                                    <div class="h-full rounded-full bg-gradient-to-r from-cyan-400 to-blue-600" style="width: {{ $campaign->progress_percentage }}%"></div>
                                </div>
                                <p class="mt-2 text-xs font-semibold text-slate-600">{{ $campaign->progress_percentage }}% processed</p>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <button wire:click="exportCampaignRecipients({{ $campaign->id }}, 'sent', 'csv')" type="button" class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-100">
                                        Sent CSV
                                    </button>
                                    <button wire:click="exportCampaignRecipients({{ $campaign->id }}, 'unsent', 'csv')" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                        Unsent CSV
                                    </button>
                                    <button wire:click="exportCampaignRecipients({{ $campaign->id }}, 'failed', 'csv')" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                        Failed CSV
                                    </button>
                                    <button wire:click="exportCampaignRecipients({{ $campaign->id }}, 'all', 'xlsx')" type="button" class="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-3 py-2 text-xs font-semibold text-cyan-700 transition hover:border-cyan-300 hover:bg-cyan-100">
                                        All XLSX
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">No campaigns are available for export yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-table>

        <div class="mt-4">{{ $campaigns->links() }}</div>
    </x-card>
    @endif

    @if ($historySection === 'recipients')
    <x-card eyebrow="Reports" title="Recipient History">
        <div class="grid gap-4 xl:grid-cols-[1.4fr_repeat(3,minmax(0,1fr))]">
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Search</span>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Recipient, email, or error message" class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
            </label>
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Status</span>
                <select wire:model.live="statusFilter" class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Audience List</span>
                <select wire:model.live="listFilter" class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                    <option value="">All lists</option>
                    @foreach ($listOptions as $list)
                        <option value="{{ $list->id }}">{{ $list->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Campaign</span>
                <select wire:model.live="campaignFilter" class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                    <option value="">All campaigns</option>
                    @foreach ($campaignOptions as $campaign)
                        <option value="{{ $campaign->id }}">{{ $this->campaignLabel($campaign) }} - {{ $campaign->template?->title ?? 'Template removed' }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button wire:click="clearReportFilters" type="button" class="inline-flex rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                Reset filters
            </button>
        </div>
    </x-card>

    <x-table>
        <table class="min-w-full divide-y divide-blue-100 text-sm">
            <thead class="bg-blue-50/80 text-left text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-semibold">Recipient</th>
                    <th class="px-4 py-3 font-semibold">Brand</th>
                    <th class="px-4 py-3 font-semibold">Campaign</th>
                    <th class="px-4 py-3 font-semibold">From Email</th>
                    <th class="px-4 py-3 font-semibold">List</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 font-semibold">Sent At</th>
                    <th class="px-4 py-3 font-semibold">Last Attempt</th>
                    <th class="px-4 py-3 font-semibold">Response</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-4">
                            <p class="font-semibold text-slate-900">{{ $log->name }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $log->email }}</p>
                        </td>
                        <td class="px-4 py-4 text-slate-600">{{ $log->campaign?->client?->name ?? '-' }}</td>
                        <td class="px-4 py-4 text-slate-600">
                            <p class="font-semibold text-slate-900">{{ $this->campaignLabel($log->campaign) }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $log->campaign?->template?->title ?? 'Template removed' }}</p>
                        </td>
                        <td class="px-4 py-4">
                            <p class="break-all text-sm font-semibold text-slate-900">{{ $log->campaign?->from_address ?: 'No sender recorded' }}</p>
                        </td>
                        <td class="px-4 py-4 text-slate-600">{{ $log->campaign?->emailList?->name ?? 'List removed' }}</td>
                        <td class="px-4 py-4">
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $log->display_status_classes }}">{{ $log->display_status_label }}</span>
                        </td>
                        <td class="px-4 py-4 text-slate-600">{{ optional($log->sent_at)->format('d M Y, h:i A') ?? '-' }}</td>
                        <td class="px-4 py-4 text-slate-600">{{ optional($log->last_attempt_at)->format('d M Y, h:i A') ?? '-' }}</td>
                        <td class="px-4 py-4 text-slate-600">
                            <p class="max-w-sm leading-6">{{ $log->response ?: ($log->isQueued() ? 'Queued for a future batch.' : 'No provider response recorded.') }}</p>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-10 text-center text-slate-500">No recipient activity matches the current filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-table>

    <div>
        {{ $logs->links() }}
    </div>
    @endif
</div>


