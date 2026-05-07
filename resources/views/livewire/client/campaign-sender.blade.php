@php
    $isActiveRun = in_array($campaign->status, [
        \App\Models\EmailCampaign::STATUS_QUEUED,
        \App\Models\EmailCampaign::STATUS_PROCESSING,
    ], true);

    $isFinishedRun = in_array($campaign->status, [
        \App\Models\EmailCampaign::STATUS_COMPLETED,
        \App\Models\EmailCampaign::STATUS_COMPLETED_WITH_ERRORS,
    ], true);

    $displayState = function ($recipient) {
        if ($recipient->status === \App\Models\EmailLog::STATUS_SENT) {
            return ['label' => 'Sent', 'class' => 'bg-emerald-100 text-emerald-700'];
        }

        if ($recipient->status === \App\Models\EmailLog::STATUS_FAILED) {
            return ['label' => 'Failed', 'class' => 'bg-rose-100 text-rose-700'];
        }

        if ($recipient->status === \App\Models\EmailLog::STATUS_BOUNCED) {
            return ['label' => 'Bounced', 'class' => 'bg-fuchsia-100 text-fuchsia-700'];
        }

        if (filled($recipient->response)) {
            return ['label' => 'Retry Later', 'class' => 'bg-amber-100 text-amber-700'];
        }

        if ($recipient->queued_at) {
            return ['label' => 'Sending', 'class' => 'bg-blue-100 text-blue-700'];
        }

        return ['label' => 'Waiting', 'class' => 'bg-slate-100 text-slate-700'];
    };
@endphp

<div
    @if ($isActiveRun && ! $workerRunning)
        wire:poll.2500ms="processBrowserBatch"
    @elseif ($isActiveRun)
        wire:poll.5s
    @endif
    class="space-y-6"
>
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

    @if ($showCompletionModal)
        <div id="campaign-complete-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/25 p-4">
            <div class="w-full max-w-md rounded-[2rem] border border-emerald-100 bg-white p-6 shadow-[0_30px_90px_-35px_rgba(16,185,129,0.65)]">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-600">Campaign Completed</p>
                        <h3 class="mt-2 font-display text-2xl font-bold text-slate-950">Queue finished</h3>
                        <p class="mt-2 text-sm text-slate-600">All recipients are processed. Sent emails are completed and bounced emails are tracked separately.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('campaign-complete-modal')?.remove()" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50" aria-label="Close">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="mt-6 grid grid-cols-3 gap-3 text-sm">
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Total</p>
                        <p class="mt-1 text-xl font-bold text-slate-950">{{ number_format($selectedStats['total']) }}</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-600">Sent</p>
                        <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($selectedStats['sent']) }}</p>
                    </div>
                    <div class="rounded-2xl border border-fuchsia-100 bg-fuchsia-50 px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-fuchsia-700">Bounced</p>
                        <p class="mt-1 text-xl font-bold text-fuchsia-700">{{ number_format($selectedStats['bounced']) }}</p>
                    </div>
                </div>

                <div class="mt-6 flex gap-3">
                    <button type="button" onclick="document.getElementById('campaign-complete-modal')?.remove()" class="inline-flex flex-1 items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Close
                    </button>
                    @if ($selectedStats['bounced'] > 0)
                        <a href="{{ route('client.bounced-emails', ['campaign' => $campaign->id]) }}" class="inline-flex flex-1 items-center justify-center rounded-full bg-fuchsia-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-fuchsia-700">
                            View Bounced
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if ($providerIssue)
        <div class="rounded-[1.6rem] border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900 shadow-lg shadow-amber-100/60">
            <strong>{{ $providerIssue['title'] }}.</strong> {{ $providerIssue['detail'] }}
        </div>
    @endif

    @if (! $smtpConfiguration['ready'])
        <div class="rounded-[1.6rem] border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800 shadow-lg shadow-rose-100/60">
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-rose-700">SMTP Required</p>
                    <p class="mt-1">{{ $smtpConfiguration['message'] }}</p>
                </div>
                <a href="{{ $smtpConfiguration['settingsUrl'] }}" class="inline-flex items-center justify-center rounded-full border border-rose-300 bg-white px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                    {{ $smtpConfiguration['actionLabel'] }}
                </a>
            </div>
        </div>
    @endif

    @if ($isActiveRun)
        <button type="button" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })" class="fixed right-5 top-28 z-40 flex items-center gap-3 rounded-full border border-cyan-200 bg-white px-4 py-3 text-sm font-semibold text-cyan-800 shadow-[0_18px_50px_-22px_rgba(8,145,178,0.85)] transition hover:border-cyan-300 hover:bg-cyan-50">
            <span class="relative flex h-10 w-10 items-center justify-center rounded-full bg-cyan-50">
                <span class="absolute h-10 w-10 animate-ping rounded-full bg-cyan-300/35"></span>
                <svg class="relative h-5 w-5 text-cyan-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0-5 5m5-5 5 5" />
                </svg>
            </span>
            <span class="hidden sm:block">
                Sending
                <span class="inline-flex gap-0.5">
                    <span class="animate-pulse">.</span><span class="animate-pulse delay-150">.</span><span class="animate-pulse delay-300">.</span>
                </span>
            </span>
        </button>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
        <x-card eyebrow="Status" :title="str($campaign->status)->headline()" />
        <x-card eyebrow="Total" :title="number_format($selectedStats['total'])" />
        <x-card eyebrow="Sent" :title="number_format($selectedStats['sent'])" />
        <x-card eyebrow="Waiting" :title="number_format($selectedStats['waiting'])" />
        <x-card eyebrow="Retry Later" :title="number_format($selectedStats['retry'])" />
        <x-card eyebrow="Bounced" :title="number_format($selectedStats['bounced'])" />
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-card title="Run Control">
            <div>
                <div class="flex items-center justify-between gap-4 text-sm text-slate-600">
                    <span>Processed {{ number_format($processedCount) }} of {{ number_format($selectedStats['total']) }}</span>
                    <span>{{ $completionRate }}%</span>
                </div>
                <div class="mt-3 h-3 rounded-full bg-blue-100">
                    <div class="h-3 rounded-full bg-gradient-to-r from-blue-600 to-cyan-400" style="width: {{ $completionRate }}%"></div>
                </div>
            </div>

            <div class="mt-6 space-y-3 text-sm text-slate-600">
                <div class="flex items-center justify-between gap-4 rounded-[1.25rem] border border-blue-100 bg-blue-50/70 px-4 py-3">
                    <span>Batch size</span>
                    <strong class="text-slate-900">{{ number_format(max(1, (int) $campaign->batch_size)) }}</strong>
                </div>
                <div class="flex items-center justify-between gap-4 rounded-[1.25rem] border border-blue-100 bg-white px-4 py-3">
                    <span>Browser batch</span>
                    <strong class="text-slate-900">{{ number_format($browserBatchSize) }}</strong>
                </div>
                <div class="flex items-center justify-between gap-4 rounded-[1.25rem] border border-blue-100 bg-white px-4 py-3">
                    <span>Ready now</span>
                    <strong class="text-slate-900">{{ number_format($selectedStats['ready_now']) }}</strong>
                </div>
                <div class="flex items-center justify-between gap-4 rounded-[1.25rem] border border-blue-100 bg-white px-4 py-3">
                    <span>Started</span>
                    <strong class="text-slate-900">{{ $campaign->last_started_at?->format('Y-m-d H:i:s') ?? '-' }}</strong>
                </div>
                <div class="flex items-center justify-between gap-4 rounded-[1.25rem] border border-blue-100 bg-white px-4 py-3">
                    <span>Finished</span>
                    <strong class="text-slate-900">{{ $campaign->last_finished_at?->format('Y-m-d H:i:s') ?? '-' }}</strong>
                </div>
                <div class="flex items-center justify-between gap-4 rounded-[1.25rem] border border-cyan-100 bg-cyan-50/70 px-4 py-3">
                    <span>Delivery engine</span>
                    <strong class="text-slate-900">{{ $workerRunning ? 'Queued background worker' : ($isActiveRun ? 'Browser fallback' : 'Idle') }}</strong>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                @if (in_array($campaign->status, ['queued', 'processing'], true))
                    <x-button type="button" wire:click="pauseCampaign({{ $campaign->id }})" data-confirm="Stop this campaign send?" variant="secondary">Stop</x-button>
                @endif
                @if ($campaign->status === 'draft')
                    @if ($smtpConfiguration['ready'])
                        <x-button type="button" wire:click="startDraftCampaign({{ $campaign->id }})" data-confirm="Start sending this campaign now?">Start send</x-button>
                    @endif
                    <a href="{{ route('client.campaigns.edit', $campaign->id) }}" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-5 py-3 text-sm font-semibold text-blue-700 transition hover:bg-blue-50">Edit setup</a>
                @endif
                @if ($campaign->status === 'paused')
                    @if ($smtpConfiguration['ready'])
                        <x-button type="button" wire:click="resumeCampaign({{ $campaign->id }})" data-confirm="Resume this campaign send?">Resume</x-button>
                    @else
                        <a href="{{ $smtpConfiguration['settingsUrl'] }}" class="inline-flex items-center justify-center rounded-full bg-rose-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-rose-700">Configure SMTP</a>
                    @endif
                @endif
                @if (in_array($campaign->status, ['completed', 'completed_with_errors', 'failed', 'paused'], true))
                    @if ($smtpConfiguration['ready'])
                        <x-button type="button" wire:click="rerunCampaign({{ $campaign->id }})" data-confirm="Restart this campaign send?" variant="secondary">Restart</x-button>
                    @else
                        <a href="{{ $smtpConfiguration['settingsUrl'] }}" class="inline-flex items-center justify-center rounded-full border border-rose-200 bg-white px-5 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">Setup SMTP First</a>
                    @endif
                @endif
            </div>
        </x-card>

        <x-card title="Send Context">
            <div class="space-y-4 text-sm text-slate-600">
                <div class="rounded-[1.35rem] border border-blue-100 bg-blue-50/70 px-4 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Draft</p>
                    <p class="mt-2 text-lg font-semibold text-slate-900">{{ $campaign->template?->title ?? 'Unknown draft' }}</p>
                    <p class="mt-2 leading-6">{{ $campaign->template?->subject ?? 'No subject available' }}</p>
                </div>
                <div class="rounded-[1.35rem] border border-emerald-100 bg-emerald-50/70 px-4 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">From Email</p>
                    <p class="mt-2 break-all text-lg font-semibold text-slate-900">{{ $campaign->from_address ?: 'No approved sender selected' }}</p>
                </div>
                <div class="rounded-[1.35rem] border border-cyan-100 bg-cyan-50/70 px-4 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-cyan-700">Audience Lists</p>
                    @if ($audienceLists->isNotEmpty())
                        <div class="mt-2 space-y-2">
                            @foreach ($audienceLists as $list)
                                <div class="flex items-center justify-between gap-3 rounded-[1rem] bg-white/70 px-3 py-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $list->name }}</p>
                                    <p class="text-xs text-slate-500">{{ number_format((int) ($list->contacts_count ?? 0)) }} rows</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 leading-6">List unavailable</p>
                    @endif
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-[1.2rem] border border-blue-100 bg-white px-4 py-3">
                        <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Created</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $campaign->created_at?->format('Y-m-d H:i:s') ?? '-' }}</p>
                    </div>
                    <div class="rounded-[1.2rem] border border-blue-100 bg-white px-4 py-3">
                        <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Selected Lists</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ number_format($audienceLists->count()) }}</p>
                    </div>
                </div>
            </div>
        </x-card>
    </div>

    <div class="flex flex-wrap gap-3">
        <button wire:click="setDetailSection('queue')" type="button" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $detailSection === 'queue' ? 'bg-gradient-to-r from-blue-600 to-cyan-500 text-white shadow-lg shadow-blue-200/70' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">
            Last 15 + Next 15
        </button>
        <button wire:click="setDetailSection('issues')" type="button" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $detailSection === 'issues' ? 'bg-gradient-to-r from-amber-500 to-rose-500 text-white shadow-lg shadow-amber-200/70' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
            Retry + Bounced
        </button>
        <button wire:click="setDetailSection('recipients')" type="button" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $detailSection === 'recipients' ? 'bg-slate-900 text-white shadow-lg shadow-slate-200/70' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
            Recipient Details
        </button>
    </div>

    @if ($isActiveRun)
        <div class="rounded-[1.4rem] border border-cyan-200 bg-white px-4 py-3 shadow-sm shadow-cyan-100/70">
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div class="flex items-center gap-3">
                    <span class="relative flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-cyan-50 ring-1 ring-cyan-100">
                        <span class="absolute h-11 w-11 animate-ping rounded-full bg-cyan-300/30"></span>
                        <svg class="relative h-6 w-6 animate-bounce text-cyan-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8.5 12 13l9-4.5M5 6h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2Z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-slate-950">Sending emails in the background</p>
                        <p class="mt-1 text-sm text-slate-600">{{ number_format($selectedStats['sent']) }} sent, {{ number_format($selectedStats['bounced']) }} bounced, {{ number_format($selectedStats['pending']) }} pending.</p>
                    </div>
                </div>
                <div class="min-w-full md:min-w-[220px]">
                    <div class="flex items-center justify-between text-xs font-semibold uppercase tracking-[0.18em] text-cyan-700">
                        <span>{{ $workerRunning ? 'Worker sending' : 'Browser sending' }}</span>
                        <span>{{ $completionRate }}%</span>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-cyan-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-blue-600 to-cyan-400 transition-all duration-500" style="width: {{ $completionRate }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($detailSection === 'queue')
    <div class="grid gap-6 xl:grid-cols-2">
        <x-card title="Last 15 Sent">
            @if ($recentSent->isEmpty())
                <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-10 text-center text-sm text-slate-500">
                    No sent recipients yet.
                </div>
            @else
                <x-table>
                    <table class="min-w-full divide-y divide-blue-100 text-sm">
                        <thead class="bg-blue-50/80 text-left text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Name</th>
                                <th class="px-4 py-3 font-semibold">Email</th>
                                <th class="px-4 py-3 font-semibold">Sent At</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50 bg-white/90">
                            @foreach ($recentSent as $recipient)
                                <tr>
                                    <td class="px-4 py-3 text-slate-700">{{ $recipient->name }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $recipient->email }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $recipient->sent_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-table>
            @endif
        </x-card>

        <x-card title="Next 15 Queue">
            @if ($currentQueuePreview->isEmpty())
                <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-10 text-center text-sm text-slate-500">
                    No waiting recipients in the active queue.
                </div>
            @else
                <x-table>
                    <table class="min-w-full divide-y divide-blue-100 text-sm">
                        <thead class="bg-blue-50/80 text-left text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Name</th>
                                <th class="px-4 py-3 font-semibold">Email</th>
                                <th class="px-4 py-3 font-semibold">Queue State</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50 bg-white/90">
                            @foreach ($currentQueuePreview as $recipient)
                                @php($state = $displayState($recipient))
                                <tr>
                                    <td class="px-4 py-3 text-slate-700">{{ $recipient->name }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $recipient->email }}</td>
                                    <td class="px-4 py-3">
                                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $state['class'] }}">{{ $state['label'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-table>
            @endif
        </x-card>
    </div>
    @endif

    @if ($detailSection === 'issues')
    <div class="grid gap-6 xl:grid-cols-2">
        <x-card title="Pending / Retry">
            @if ($retryPreview->isEmpty())
                <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-10 text-center text-sm text-slate-500">
                    No retry items right now.
                </div>
            @else
                <x-table>
                    <table class="min-w-full divide-y divide-blue-100 text-sm">
                        <thead class="bg-blue-50/80 text-left text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Name</th>
                                <th class="px-4 py-3 font-semibold">Email</th>
                                <th class="px-4 py-3 font-semibold">Last Attempt</th>
                                <th class="px-4 py-3 font-semibold">Message</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50 bg-white/90">
                            @foreach ($retryPreview as $recipient)
                                <tr>
                                    <td class="px-4 py-3 text-slate-700">{{ $recipient->name }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $recipient->email }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $recipient->last_attempt_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ \Illuminate\Support\Str::limit($recipient->last_error ?: '-', 120) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-table>
            @endif
        </x-card>

        <x-card title="Bounced Emails">
            @if ($failedPreview->isEmpty())
                <div class="rounded-[1.5rem] border border-dashed border-rose-200 bg-rose-50/60 px-6 py-10 text-center text-sm text-slate-500">
                    No bounced recipients right now.
                </div>
            @else
                <x-table>
                    <table class="min-w-full divide-y divide-rose-100 text-sm">
                        <thead class="bg-rose-50/80 text-left text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Name</th>
                                <th class="px-4 py-3 font-semibold">Email</th>
                                <th class="px-4 py-3 font-semibold">Last Attempt</th>
                                <th class="px-4 py-3 font-semibold">Message</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-rose-50 bg-white/90">
                            @foreach ($failedPreview as $recipient)
                                <tr>
                                    <td class="px-4 py-3 text-slate-700">{{ $recipient->name }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $recipient->email }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $recipient->last_attempt_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ \Illuminate\Support\Str::limit($recipient->last_error ?: '-', 120) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-table>
            @endif
        </x-card>
    </div>
    @endif

    @if ($detailSection === 'recipients')
    <x-card title="Recipient Details">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex flex-wrap gap-2">
                <button wire:click="setRecipientView('current')" type="button" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $recipientViewState === 'current' ? 'bg-gradient-to-r from-blue-600 to-cyan-500 text-white shadow-lg shadow-blue-200/70' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">Current Queue</button>
                <button wire:click="setRecipientView('sent')" type="button" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $recipientViewState === 'sent' ? 'bg-gradient-to-r from-blue-600 to-cyan-500 text-white shadow-lg shadow-blue-200/70' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">Sent</button>
                <button wire:click="setRecipientView('retry')" type="button" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $recipientViewState === 'retry' ? 'bg-amber-500 text-white shadow-lg shadow-amber-200/70' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">Retry Later</button>
                <button wire:click="setRecipientView('bounced')" type="button" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $recipientViewState === 'bounced' ? 'bg-fuchsia-600 text-white shadow-lg shadow-fuchsia-200/70' : 'bg-fuchsia-50 text-fuchsia-700 hover:bg-fuchsia-100' }}">Bounced</button>
                <button wire:click="setRecipientView('all')" type="button" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $recipientViewState === 'all' ? 'bg-slate-900 text-white shadow-lg shadow-slate-200/70' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">All</button>
            </div>
            <div class="flex w-full flex-col gap-3 sm:flex-row xl:max-w-xl">
                <input wire:model.live.debounce.300ms="recipientSearch" type="search" placeholder="Search name, email, or message" class="w-full rounded-2xl border-blue-200 bg-blue-50/60">
                @if (trim($recipientSearch) !== '')
                    <button wire:click="clearRecipientSearch" type="button" class="inline-flex items-center justify-center rounded-full bg-white px-4 py-2 text-sm font-semibold text-blue-700 ring-1 ring-blue-100 transition hover:bg-blue-50">Clear</button>
                @endif
            </div>
        </div>

        @if ($recipients && $recipients->isNotEmpty())
            <x-table class="mt-5">
                <table class="min-w-full divide-y divide-blue-100 text-sm">
                    <thead class="bg-blue-50/80 text-left text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Name</th>
                            <th class="px-4 py-3 font-semibold">Email</th>
                            <th class="px-4 py-3 font-semibold">State</th>
                            <th class="px-4 py-3 font-semibold">Queued At</th>
                            <th class="px-4 py-3 font-semibold">Sent At</th>
                            <th class="px-4 py-3 font-semibold">Last Attempt</th>
                            <th class="px-4 py-3 font-semibold">Message</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white/90">
                        @foreach ($recipients as $recipient)
                            @php($state = $displayState($recipient))
                            <tr>
                                <td class="px-4 py-3 text-slate-700">{{ $recipient->name }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $recipient->email }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $state['class'] }}">{{ $state['label'] }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $recipient->queued_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $recipient->sent_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $recipient->last_attempt_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $recipient->last_error ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-table>
            <div class="mt-4">{{ $recipients->links() }}</div>
        @else
            <div class="mt-5 rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-10 text-center text-sm text-slate-500">
                No recipients matched this section.
            </div>
        @endif
    </x-card>
    @endif
</div>

