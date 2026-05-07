<div class="space-y-6">
    <div class="flex justify-end">
        <a href="{{ route('client.campaigns.create') }}" class="inline-flex items-center gap-2 rounded-full bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow hover:bg-blue-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Create campaign
        </a>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-700">
            {{ session('error') }}
        </div>
    @endif

    @if (! $smtpConfiguration['ready'])
        <div class="rounded-[1.5rem] border border-amber-200 bg-amber-50 px-5 py-4 shadow-sm">
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-amber-700">SMTP Required</p>
                    <p class="mt-1 text-sm text-amber-900">{{ $smtpConfiguration['message'] }}</p>
                </div>
                <a href="{{ $smtpConfiguration['settingsUrl'] }}" class="inline-flex items-center justify-center rounded-full border border-amber-300 bg-white px-4 py-2 text-sm font-semibold text-amber-800 transition hover:bg-amber-100">
                    {{ $smtpConfiguration['actionLabel'] }}
                </a>
            </div>
        </div>
    @endif

    <div class="space-y-6">
        @if ($draftCampaigns->isNotEmpty())
        <x-card title="Draft Campaigns">
                        <x-table>
                            <table class="min-w-full divide-y divide-amber-100 text-sm">
                                <thead class="bg-amber-50/60 text-left text-slate-500">
                                    <tr>
                                        <th class="px-3 py-3 font-semibold">Name</th>
                                        <th class="px-3 py-3 font-semibold">Template / Sender</th>
                                        <th class="px-3 py-3 font-semibold">Lists</th>
                                        <th class="px-3 py-3 font-semibold">Audience</th>
                                        <th class="px-3 py-3 font-semibold text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-amber-50">
                                    @foreach ($draftCampaigns as $campaign)
                                        <tr>
                                            <td class="px-3 py-4 align-top">
                                                <p class="font-bold text-slate-900">{{ $campaign->ui_name }}</p>
                                                <p class="mt-1 text-xs text-slate-500">Saved: {{ $campaign->ui_updated_label }}</p>
                                            </td>
                                            <td class="px-3 py-4 align-top text-slate-600">
                                                <p class="font-medium text-slate-800">{{ $campaign->template?->title ?? 'Unknown' }}</p>
                                                <p class="mt-1 break-all text-xs font-semibold text-blue-700">{{ $campaign->from_address ?: 'No approved sender selected' }}</p>
                                            </td>
                                            <td class="px-3 py-4 align-top text-slate-600">
                                                <p class="text-xs">{{ $campaign->ui_audience_label ?: 'No lists selected' }}</p>
                                            </td>
                                            <td class="px-3 py-4 align-top text-xs text-slate-500 space-y-1">
                                                <p><span class="font-bold text-slate-800">{{ number_format($campaign->ui_audience_rows) }}</span> total rows</p>
                                                <p><span class="font-bold text-blue-600">{{ count($campaign->audienceListIds()) }}</span> selected lists</p>
                                            </td>
                                            <td class="px-3 py-4 align-top text-right">
                                                <div class="flex justify-end gap-2">
                                                    <a href="{{ route('client.campaigns.edit', $campaign->id) }}" class="inline-flex rounded bg-slate-50 px-2.5 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100">Edit</a>
                                                    <button type="button" wire:click="startDraftCampaign({{ $campaign->id }})" data-confirm="Start sending this campaign now?" class="inline-flex rounded bg-blue-50 px-2.5 py-1.5 text-xs font-bold text-blue-700 transition hover:bg-blue-100">Start Campaign</button>
                                                    <form method="POST" action="{{ route('client.campaigns.destroy', ['campaign' => $campaign->id]) }}" data-confirm="Delete this campaign draft?">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="redirect_route" value="client.campaigns">
                                                        <button type="submit" class="inline-flex rounded bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100">Delete</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </x-table>
        </x-card>
        @endif

        @if ($scheduledCampaigns->isNotEmpty())
        <x-card title="Scheduled Campaigns">
            <x-table>
                <table class="min-w-full divide-y divide-indigo-100 text-sm">
                    <thead class="bg-indigo-50/60 text-left text-slate-500">
                        <tr>
                            <th class="px-3 py-3 font-semibold">Name</th>
                            <th class="px-3 py-3 font-semibold">Template / Sender</th>
                            <th class="px-3 py-3 font-semibold">Schedule</th>
                            <th class="px-3 py-3 font-semibold">Audience</th>
                            <th class="px-3 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-indigo-50">
                        @foreach ($scheduledCampaigns as $campaign)
                            <tr>
                                <td class="px-3 py-4 align-top">
                                    <p class="font-bold text-slate-900">{{ $campaign->ui_name }}</p>
                                    <span class="mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $campaign->ui_status_classes }}">
                                        {{ $campaign->ui_status_label }}
                                    </span>
                                </td>
                                <td class="px-3 py-4 align-top text-slate-600">
                                    <p class="font-medium text-slate-800">{{ $campaign->template?->title ?? 'Unknown' }}</p>
                                    <p class="mt-1 break-all text-xs font-semibold text-blue-700">{{ $campaign->from_address ?: 'No approved sender selected' }}</p>
                                </td>
                                <td class="px-3 py-4 align-top text-slate-600">
                                    <p class="font-semibold text-slate-900">{{ $campaign->scheduled_at?->timezone($campaign->scheduled_timezone ?: config('app.schedule_timezone', 'Asia/Kolkata'))->format('d M Y') ?? '-' }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $campaign->scheduled_at?->timezone($campaign->scheduled_timezone ?: config('app.schedule_timezone', 'Asia/Kolkata'))->format('h:i A') ?? '-' }}</p>
                                </td>
                                <td class="px-3 py-4 align-top text-xs text-slate-500 space-y-1">
                                    <p><span class="font-bold text-slate-800">{{ number_format($campaign->ui_audience_rows) }}</span> total rows</p>
                                    <p><span class="font-bold text-blue-600">{{ count($campaign->audienceListIds()) }}</span> selected lists</p>
                                </td>
                                <td class="px-3 py-4 align-top text-right">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('client.campaigns.edit', $campaign->id) }}" class="inline-flex rounded bg-slate-50 px-2.5 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100">Edit</a>
                                        <button type="button" wire:click="startDraftCampaign({{ $campaign->id }})" data-confirm="Start this scheduled campaign now?" class="inline-flex rounded bg-blue-50 px-2.5 py-1.5 text-xs font-bold text-blue-700 transition hover:bg-blue-100">Start Now</button>
                                        <button type="button" wire:click="cancelSchedule({{ $campaign->id }})" data-confirm="Cancel this campaign schedule?" class="inline-flex rounded bg-indigo-50 px-2.5 py-1.5 text-xs font-bold text-indigo-700 transition hover:bg-indigo-100">Cancel</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-table>
        </x-card>
        @endif

        @if ($runningCampaigns->isNotEmpty())
        <div @if ($runningCampaigns->isNotEmpty()) wire:poll.15s @endif>
            <x-card title="Running Campaigns">
                        <x-table>
                            <table class="min-w-full divide-y divide-blue-100 text-sm">
                                <thead class="bg-blue-50/60 text-left text-slate-500">
                                    <tr>
                                        <th class="px-3 py-3 font-semibold">Name</th>
                                        <th class="px-3 py-3 font-semibold">Draft / Audience</th>
                                        <th class="px-3 py-3 font-semibold">Live Status</th>
                                        <th class="px-3 py-3 font-semibold">Delivery Logs</th>
                                        <th class="px-3 py-3 font-semibold text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-blue-50">
                                    @foreach ($runningCampaigns as $campaign)
                                        <tr>
                                            <td class="px-3 py-4 align-top">
                                                <p class="font-bold text-slate-900">{{ $campaign->ui_name }}</p>
                                                <p class="mt-1 flex items-center gap-2 text-xs text-slate-500">
                                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-600">{{ $campaign->progress_percentage }}% done</span>
                                                </p>
                                            </td>
                                            <td class="px-3 py-4 align-top text-slate-600">
                                                <p class="font-medium text-slate-800">{{ $campaign->template?->title ?? 'Unknown' }}</p>
                                                <p class="mt-1 text-xs">{{ $campaign->ui_audience_label ?: 'Unknown' }} ({{ number_format($campaign->ui_audience_rows) }} rows)</p>
                                            </td>
                                            <td class="px-3 py-4 align-top">
                                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $campaign->ui_status_classes }}">
                                                    {{ $campaign->ui_status_label }}
                                                </span>
                                                <div class="mt-3 h-1.5 w-32 overflow-hidden rounded-full bg-slate-100">
                                                    <div class="h-1.5 rounded-full bg-blue-500" style="width: {{ $campaign->progress_percentage }}%"></div>
                                                </div>
                                            </td>
                                            <td class="px-3 py-4 align-top text-xs text-slate-500 space-y-1">
                                                <p><span class="font-bold text-slate-800">{{ number_format($campaign->ui_sent_count) }}</span> sent</p>
                                                <p><span class="font-bold text-blue-600">{{ number_format($campaign->ui_pending_count) }}</span> pending</p>
                                                <p>
                                                    <a href="{{ route('client.campaigns.show', ['campaign' => $campaign->id, 'section' => 'recipients', 'view' => 'bounced']) }}" class="font-bold text-fuchsia-600 hover:text-fuchsia-700">{{ number_format($campaign->ui_bounced_count) }}</a>
                                                    bounced
                                                </p>
                                            </td>
                                            <td class="px-3 py-4 align-top text-right">
                                                <a href="{{ route('client.campaigns.show', $campaign->id) }}" class="inline-flex rounded bg-blue-50 px-2.5 py-1.5 text-xs font-bold text-blue-700 transition hover:bg-blue-100">View Details</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </x-table>
            </x-card>
        </div>
        @endif

        <x-card title="Completed Campaigns">
                    @if ($completedCampaigns->isNotEmpty())
                        <x-table>
                            <table class="min-w-full divide-y divide-emerald-100 text-sm">
                                <thead class="bg-emerald-50/60 text-left text-slate-500">
                                    <tr>
                                        <th class="px-3 py-3 font-semibold">Name</th>
                                        <th class="px-3 py-3 font-semibold">Draft / Audience</th>
                                        <th class="px-3 py-3 font-semibold">Delivery Log</th>
                                        <th class="px-3 py-3 font-semibold text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-emerald-50">
                                    @foreach ($completedCampaigns as $campaign)
                                        <tr>
                                            <td class="px-3 py-4 align-top">
                                                <p class="font-bold text-slate-900">{{ $campaign->ui_name }}</p>
                                                <p class="mt-1 text-xs text-slate-500">Finished: {{ $campaign->ui_updated_label }}</p>
                                            </td>
                                            <td class="px-3 py-4 align-top text-slate-600">
                                                <p class="font-medium text-slate-800">{{ $campaign->template?->title ?? 'Unknown' }}</p>
                                                <p class="mt-1 text-xs">{{ $campaign->ui_audience_label ?: 'Unknown' }}</p>
                                            </td>
                                            <td class="px-3 py-4 align-top text-xs text-slate-500 space-y-1">
                                                <p><span class="font-bold text-slate-800">{{ number_format($campaign->total) }}</span> total</p>
                                                <p><span class="font-bold text-emerald-600">{{ number_format($campaign->ui_sent_count) }}</span> sent</p>
                                                <p>
                                                    <a href="{{ route('client.campaigns.show', ['campaign' => $campaign->id, 'section' => 'recipients', 'view' => 'bounced']) }}" class="font-bold text-fuchsia-600 hover:text-fuchsia-700">{{ number_format($campaign->ui_bounced_count) }}</a>
                                                    bounced
                                                </p>
                                            </td>
                                            <td class="px-3 py-4 align-top text-right">
                                                <div class="flex justify-end gap-2">
                                                    <a href="{{ route('client.campaigns.show', $campaign->id) }}" class="inline-flex rounded bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100">View Report</a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </x-table>
                        <div class="mt-4">{{ $completedCampaigns->links() }}</div>
                    @else
                        <div class="flex h-16 items-center justify-center rounded-2xl border border-dashed border-emerald-200 bg-emerald-50/30 px-6 text-center text-sm text-slate-500">
                            No completed campaigns right now.
                        </div>
                    @endif
        </x-card>
    </div>
</div>
