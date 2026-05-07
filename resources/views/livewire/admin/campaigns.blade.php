<div class="space-y-8" wire:poll.8s>
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-card title="{{ number_format($stats['active']) }}">Active</x-card>
        <x-card title="{{ number_format($stats['completed']) }}">Completed</x-card>
        <x-card title="{{ number_format($stats['sent']) }}">Campaigns</x-card>
        <x-card title="{{ number_format($stats['bounced']) }}">Bounced</x-card>
    </section>

    @if (session('success'))
        <div class="rounded-[1.5rem] border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-700 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    <x-card title="Campaign Filters">
        <div class="grid gap-4 xl:grid-cols-[1.4fr_0.8fr]">
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Search</span>
                <input wire:model.live="search" type="text" placeholder="Client, template, or list name" class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
            </label>
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Status</span>
                <select wire:model.live="statusFilter" class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}">{{ str($status)->headline() }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </x-card>

    <x-table>
        <table class="min-w-full divide-y divide-blue-100 text-sm">
            <thead class="bg-blue-50/80 text-left text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-semibold">Client</th>
                    <th class="px-4 py-3 font-semibold">Template</th>
                    <th class="px-4 py-3 font-semibold">From Email</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 font-semibold">Progress</th>
                    <th class="px-4 py-3 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                @forelse ($campaigns as $campaign)
                    @php
                        $statusClasses = match ($campaign->status) {
                            \App\Models\EmailCampaign::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-700',
                            \App\Models\EmailCampaign::STATUS_COMPLETED_WITH_ERRORS => 'bg-amber-100 text-amber-700',
                            \App\Models\EmailCampaign::STATUS_FAILED => 'bg-rose-100 text-rose-700',
                            \App\Models\EmailCampaign::STATUS_PAUSED => 'bg-sky-100 text-sky-700',
                            default => 'bg-blue-100 text-blue-700',
                        };
                    @endphp
                    <tr>
                        <td class="px-4 py-4">
                            <p class="font-semibold text-slate-900">{{ $campaign->client?->company_name ?: $campaign->client?->name }}</p>
                            @if ($campaign->client)
                                <a href="{{ route('admin.clients.show', $campaign->client->id) }}" class="mt-1 inline-flex text-xs font-semibold text-slate-500 transition hover:text-blue-700">Client details</a>
                            @endif
                            <button wire:click="selectCampaign({{ $campaign->id }})" type="button" class="mt-2 inline-flex rounded-full border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                Inspect campaign
                            </button>
                        </td>
                        <td class="px-4 py-4 text-slate-600">
                            <p>{{ $campaign->template?->title ?? 'Template removed' }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $campaign->emailList?->name ?? 'List removed' }}</p>
                        </td>
                        <td class="px-4 py-4">
                            <p class="break-all font-semibold text-slate-900">{{ $campaign->from_address ?: 'No sender recorded' }}</p>
                        </td>
                        <td class="px-4 py-4">
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">{{ str($campaign->status)->headline() }}</span>
                        </td>
                        <td class="px-4 py-4 text-slate-600">
                            <p>{{ $campaign->processed_count }}/{{ max($campaign->total, $campaign->sent_recipients_count + $campaign->bounced_recipients_count) }}</p>
                            <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-blue-100">
                                <div class="h-full rounded-full bg-gradient-to-r from-cyan-400 to-blue-600" style="width: {{ $campaign->progress_percentage }}%"></div>
                            </div>
                            <p class="mt-2 text-xs font-semibold text-slate-500">{{ $campaign->progress_percentage }}%</p>
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex flex-wrap gap-3 text-sm font-semibold">
                                @if (in_array($campaign->status, [\App\Models\EmailCampaign::STATUS_QUEUED, \App\Models\EmailCampaign::STATUS_PROCESSING], true))
                                    <button wire:click="pauseCampaign({{ $campaign->id }})" data-confirm="Pause this campaign?" type="button" class="text-blue-700">Pause</button>
                                @endif
                                @if ($campaign->status === \App\Models\EmailCampaign::STATUS_PAUSED)
                                    <button wire:click="resumeCampaign({{ $campaign->id }})" data-confirm="Resume this campaign?" type="button" class="text-blue-700">Resume</button>
                                @endif
                                @if (in_array($campaign->status, [\App\Models\EmailCampaign::STATUS_COMPLETED, \App\Models\EmailCampaign::STATUS_COMPLETED_WITH_ERRORS, \App\Models\EmailCampaign::STATUS_FAILED], true))
                                    <button wire:click="rerunCampaign({{ $campaign->id }})" data-confirm="Restart this campaign?" type="button" class="text-slate-700">Restart</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">No campaigns available.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-table>

    <div>{{ $campaigns->links() }}</div>

    @if ($selectedCampaign && $selectedStats && $recipients)
        <div class="space-y-6">
            <x-card eyebrow="Selected Campaign" title="Campaign #{{ $selectedCampaign->id }}" description="{{ $selectedCampaign->client?->company_name ?: $selectedCampaign->client?->name }} | {{ $selectedCampaign->template?->title ?? 'Template removed' }}">
                @if ($providerIssue)
                    <div class="mb-5 rounded-[1.4rem] border border-amber-200 bg-amber-50/80 px-4 py-4 text-sm text-amber-800">
                        <p class="font-semibold">{{ $providerIssue['title'] }}</p>
                        <p class="mt-2 leading-6">{{ $providerIssue['detail'] }}</p>
                    </div>
                @endif

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <div class="rounded-[1.3rem] border border-blue-100 bg-blue-50/70 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-blue-600">Total</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($selectedStats['total']) }}</p>
                    </div>
                    <div class="rounded-[1.3rem] border border-emerald-100 bg-emerald-50/80 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-emerald-700">Campaigns</p>
                        <p class="mt-2 text-2xl font-semibold text-emerald-800">{{ number_format($selectedStats['sent']) }}</p>
                    </div>
                    <div class="rounded-[1.3rem] border border-fuchsia-100 bg-fuchsia-50/80 px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-fuchsia-700">Bounced</p>
                        <p class="mt-2 text-2xl font-semibold text-fuchsia-800">{{ number_format($selectedStats['bounced']) }}</p>
                    </div>
                    <div class="rounded-[1.3rem] border border-blue-100 bg-white px-4 py-4">
                        <p class="text-xs uppercase tracking-[0.22em] text-slate-400">Batch</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($selectedCampaign->batch_size ?: 0) }}</p>
                    </div>
                </div>

                <div class="mt-6 rounded-[1.4rem] border border-blue-100 bg-white px-4 py-4">
                    <div class="flex items-center justify-between gap-4 text-sm text-slate-600">
                        <span>Campaign progress</span>
                        <span class="font-semibold text-slate-900">{{ $selectedCampaign->progress_percentage }}%</span>
                    </div>
                    <div class="mt-3 h-3 overflow-hidden rounded-full bg-blue-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-cyan-400 via-blue-500 to-blue-700" style="width: {{ $selectedCampaign->progress_percentage }}%"></div>
                    </div>
                    <div class="mt-4 space-y-2 text-sm text-slate-600">
                        <p><span class="font-semibold text-slate-900">List:</span> {{ $selectedCampaign->emailList?->name ?? 'List removed' }}</p>
                        <p><span class="font-semibold text-slate-900">From email:</span> <span class="break-all font-semibold text-blue-700">{{ $selectedCampaign->from_address ?: 'No sender recorded' }}</span></p>
                        <p><span class="font-semibold text-slate-900">Started:</span> {{ optional($selectedCampaign->last_started_at)->format('d M Y, h:i A') ?? 'Not started' }}</p>
                        <p><span class="font-semibold text-slate-900">Finished:</span> {{ optional($selectedCampaign->last_finished_at)->format('d M Y, h:i A') ?? 'Still running' }}</p>
                    </div>
                </div>
            </x-card>

            <x-card title="Recipient Details">
                <div class="grid gap-4 xl:grid-cols-[1fr_auto] xl:items-end">
                    <label class="space-y-2 text-sm font-medium text-slate-700">
                        <span>Recipient search</span>
                        <input wire:model.live="recipientSearch" type="text" placeholder="Name, email, or error message" class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                    </label>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['sent' => 'Campaigns', 'bounced' => 'Bounced', 'all' => 'All'] as $view => $label)
                            <button wire:click="setRecipientView('{{ $view }}')" type="button" class="inline-flex rounded-full border px-3 py-2 text-xs font-semibold transition {{ $recipientViewState === $view ? 'border-blue-400 bg-blue-600 text-white' : 'border-blue-200 bg-white text-blue-700 hover:border-blue-300 hover:bg-blue-50' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="mt-5 overflow-hidden rounded-[1.4rem] border border-blue-100">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-blue-100 text-sm">
                            <thead class="bg-blue-50/80 text-left text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Recipient</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 font-semibold">Attempts</th>
                                    <th class="px-4 py-3 font-semibold">Last Activity</th>
                                    <th class="px-4 py-3 font-semibold">Response</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                                @forelse ($recipients as $recipient)
                                    <tr>
                                        <td class="px-4 py-4">
                                            <p class="font-semibold text-slate-900">{{ $recipient->name }}</p>
                                            <p class="mt-1 text-xs text-slate-500">{{ $recipient->email }}</p>
                                        </td>
                                        <td class="px-4 py-4">
                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $recipient->display_status_classes }}">{{ $recipient->display_status_label }}</span>
                                        </td>
                                        <td class="px-4 py-4 text-slate-600">{{ number_format($recipient->attempt_count) }}</td>
                                        <td class="px-4 py-4 text-slate-600">
                                            {{ optional($recipient->sent_at ?? $recipient->last_attempt_at ?? $recipient->queued_at)->format('d M Y, h:i A') ?? '-' }}
                                        </td>
                                        <td class="px-4 py-4 text-slate-600">
                                            <p class="max-w-sm leading-6">{{ $recipient->response ?: ($recipient->isQueued() ? 'Queued for a future batch.' : 'No provider response recorded.') }}</p>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">No recipients match the current filters.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-4">
                    {{ $recipients->links() }}
                </div>
            </x-card>
        </div>
    @endif
</div>
