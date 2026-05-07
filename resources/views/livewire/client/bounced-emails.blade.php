<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-3">
        <x-card eyebrow="Bounced Emails" :title="number_format($summary['total'])" />
        <x-card eyebrow="Hard Bounce" :title="number_format($summary['hard'])" />
        <x-card eyebrow="Soft Bounce" :title="number_format($summary['soft'])" />
    </div>

    @if (! $selectedCampaign)
        <x-card eyebrow="Campaigns" title="Campaigns With Bounced Emails">
            <div class="overflow-x-auto">
            <x-table>
                <table class="min-w-full divide-y divide-fuchsia-100 text-sm">
                    <thead class="bg-fuchsia-50/70 text-left text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Campaign</th>
                            <th class="px-4 py-3 font-semibold">List</th>
                            <th class="px-4 py-3 font-semibold">From Email</th>
                            <th class="px-4 py-3 font-semibold">Bounce Count</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fuchsia-50 bg-white/90 align-top">
                        @forelse ($campaigns as $campaign)
                            <tr>
                                <td class="px-4 py-4">
                                    <p class="font-semibold text-slate-950">{{ $this->campaignLabel($campaign) }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $campaign->template?->title ?? 'Template removed' }}</p>
                                    <p class="mt-1 text-xs text-slate-400">{{ optional($campaign->last_started_at)->format('d M Y, h:i A') ?: 'Not started' }}</p>
                                </td>
                                <td class="px-4 py-4 text-slate-600">{{ $campaign->emailList?->name ?? 'List removed' }}</td>
                                <td class="px-4 py-4">
                                    <p class="break-all font-semibold text-slate-900">{{ $campaign->from_address ?: 'No sender recorded' }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $campaign->client?->name ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-4 text-slate-600">
                                    <p><span class="font-bold text-fuchsia-700">{{ number_format($campaign->bounced_recipients_count) }}</span> bounced</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ number_format($campaign->hard_bounced_recipients_count) }} hard, {{ number_format($campaign->soft_bounced_recipients_count) }} soft</p>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex rounded-full bg-fuchsia-100 px-3 py-1 text-xs font-semibold text-fuchsia-700">{{ str($campaign->status)->headline() }}</span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('client.bounced-emails', ['campaign' => $campaign->id]) }}" class="inline-flex rounded-full bg-fuchsia-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-fuchsia-700">
                                            View
                                        </a>
                                        <button wire:click="exportBouncedEmails({{ $campaign->id }}, 'csv')" type="button" class="inline-flex rounded-full border border-fuchsia-200 bg-white px-4 py-2 text-xs font-semibold text-fuchsia-700 transition hover:bg-fuchsia-50">
                                            CSV
                                        </button>
                                        <button wire:click="exportBouncedEmails({{ $campaign->id }}, 'xlsx')" type="button" class="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-4 py-2 text-xs font-semibold text-cyan-700 transition hover:bg-cyan-100">
                                            XLSX
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500">No campaigns have bounced emails yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-table>
            </div>

            <div class="mt-4">{{ $campaigns->links() }}</div>
        </x-card>
    @else
        <div class="flex flex-col gap-3 rounded-[1.6rem] border border-fuchsia-200 bg-fuchsia-50/80 px-5 py-4 text-sm text-fuchsia-950 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-fuchsia-700">Campaign Bounces</p>
                <p class="mt-1 font-semibold">{{ $this->campaignLabel($selectedCampaign) }}</p>
                <p class="mt-1 text-xs text-fuchsia-800">{{ $selectedCampaign->emailList?->name ?? 'List removed' }} | {{ $selectedCampaign->from_address ?: 'No sender recorded' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button wire:click="exportBouncedEmails({{ $selectedCampaign->id }}, 'csv')" type="button" class="inline-flex rounded-full border border-fuchsia-200 bg-white px-4 py-2 text-sm font-semibold text-fuchsia-700 transition hover:bg-fuchsia-100">
                    Export CSV
                </button>
                <button wire:click="exportBouncedEmails({{ $selectedCampaign->id }}, 'xlsx')" type="button" class="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-4 py-2 text-sm font-semibold text-cyan-700 transition hover:bg-cyan-100">
                    Export XLSX
                </button>
                <button wire:click="backToCampaigns" type="button" class="inline-flex rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Back
                </button>
            </div>
        </div>

        <x-card eyebrow="Verification" title="Bounced Email Details">
            <div class="grid gap-4 lg:grid-cols-[1fr_auto]">
                <label class="space-y-2 text-sm font-medium text-slate-700">
                    <span>Search</span>
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Email, name, or bounce reason" class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                </label>
                <div class="flex items-end">
                    <button wire:click="clearFilters" type="button" class="inline-flex min-h-[48px] items-center justify-center rounded-full border border-blue-200 bg-white px-5 text-sm font-semibold text-blue-700 transition hover:bg-blue-50">
                        Clear
                    </button>
                </div>
            </div>
        </x-card>

        <div class="overflow-x-auto">
        <x-table>
            <table class="min-w-[1180px] divide-y divide-fuchsia-100 text-sm">
                <thead class="bg-fuchsia-50/70 text-left text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Name</th>
                        <th class="px-4 py-3 font-semibold">Bounced Email</th>
                        <th class="px-4 py-3 font-semibold">List</th>
                        <th class="px-4 py-3 font-semibold">Detected</th>
                        <th class="px-4 py-3 font-semibold">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-fuchsia-50 bg-white/90 align-top">
                    @forelse ($bounces as $bounce)
                        @php
                            $isExpanded = in_array($bounce->id, $expandedBounceIds, true);
                            $detailText = $bounce->bounce_reason ?: $bounce->response ?: 'No bounce reason recorded.';
                            $fullDetail = $detailText;
                            if (filled($bounce->diagnostic_code)) {
                                $fullDetail .= "\nDiagnostic: ".$bounce->diagnostic_code;
                            }
                        @endphp
                        <tr>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-950">{{ $bounce->contact_name ?: 'No contact name' }}</p>
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $bounce->bounce_type === 'soft' ? 'bg-amber-100 text-amber-700' : 'bg-fuchsia-100 text-fuchsia-700' }}">
                                    {{ $bounce->bounce_type ? str($bounce->bounce_type)->headline() : 'Bounced' }}
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <p class="break-all font-semibold text-slate-950">{{ $bounce->email }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ $bounce->campaign?->emailList?->name ?? 'List removed' }}</td>
                            <td class="px-4 py-4 text-slate-600">{{ optional($bounce->bounce_detected_at)->format('d M Y, h:i A') ?? optional($bounce->updated_at)->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-4 text-slate-600">
                                <div class="max-w-md">
                                    @if ($isExpanded)
                                        <p class="leading-6 whitespace-pre-line">{{ $fullDetail }}</p>
                                    @else
                                        <div class="relative max-w-md pr-16" style="max-height: 4.5rem;">
                                            <p
                                                class="overflow-hidden leading-6 whitespace-pre-line"
                                                style="display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:3;"
                                            >{{ $fullDetail }}</p>
                                            @if (strlen($fullDetail) > 170)
                                                <button wire:click="toggleBounceDetails({{ $bounce->id }})" type="button" class="absolute bottom-0 right-0 inline-flex rounded-full border border-fuchsia-200 bg-white px-3 py-1 text-xs font-semibold text-fuchsia-700 transition hover:bg-fuchsia-50">
                                                    More
                                                </button>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                                @if ($isExpanded && strlen($fullDetail) > 170)
                                    <button wire:click="toggleBounceDetails({{ $bounce->id }})" type="button" class="mt-2 inline-flex rounded-full border border-fuchsia-200 bg-white px-3 py-1 text-xs font-semibold text-fuchsia-700 transition hover:bg-fuchsia-50">
                                        Less
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">No bounced emails found for this campaign.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-table>
        </div>

        <div>
            {{ $bounces->links() }}
        </div>
    @endif
</div>
