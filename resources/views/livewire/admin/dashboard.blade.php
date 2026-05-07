<div class="space-y-8">
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ([
            ['label' => 'Total Clients', 'value' => $stats['clients'], 'tone' => 'blue'],
            ['label' => 'Total Brands', 'value' => $stats['brands'], 'tone' => 'cyan'],
            ['label' => 'Total Campaigns', 'value' => $stats['campaigns'], 'tone' => 'slate'],
            ['label' => 'Credits Used', 'value' => $stats['credits_used'], 'tone' => 'emerald'],
            ['label' => 'Total Bounced', 'value' => $stats['bounced'], 'tone' => 'rose'],
        ] as $stat)
            @php
                $toneClasses = match ($stat['tone']) {
                    'cyan' => 'border-cyan-100 bg-cyan-50/80 text-cyan-700',
                    'emerald' => 'border-emerald-100 bg-emerald-50/70 text-emerald-700',
                    'rose' => 'border-rose-100 bg-rose-50/80 text-rose-700',
                    'slate' => 'border-slate-200 bg-slate-50 text-slate-700',
                    default => 'border-blue-100 bg-blue-50/80 text-blue-700',
                };
            @endphp
            <div class="rounded-[1.5rem] border px-5 py-4 shadow-sm {{ $toneClasses }}">
                <p class="text-xs font-semibold uppercase tracking-[0.22em]">{{ $stat['label'] }}</p>
                <p class="mt-3 text-3xl font-bold text-slate-950">{{ number_format($stat['value']) }}</p>
            </div>
        @endforeach
    </section>

    @if ($accountSummaries->isNotEmpty())
        <section class="rounded-[1.8rem] border border-blue-100 bg-white p-6 shadow-lg shadow-blue-100/40">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.32em] text-blue-600">Account Breakdown</p>
                    <h3 class="mt-2 font-display text-2xl font-bold text-slate-950">Per-account totals and percentages</h3>
                </div>
            </div>

            <div class="mt-6 grid gap-4 xl:grid-cols-2">
                @foreach ($accountSummaries as $account)
                    @php
                        $statusClasses = $account['status'] === 'active'
                            ? 'bg-emerald-100 text-emerald-700'
                            : 'bg-rose-100 text-rose-700';
                    @endphp
                    <div class="rounded-[1.5rem] border border-blue-100 bg-white p-5 shadow-sm shadow-blue-100/40">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-display text-2xl font-bold text-slate-950">{{ $account['name'] }}</p>
                                    <span class="inline-flex rounded-full px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] {{ $statusClasses }}">{{ str($account['status'])->headline() }}</span>
                                </div>
                                <p class="mt-2 text-sm text-slate-600">{{ $account['email'] }}</p>
                            </div>

                            <div class="grid gap-2 sm:text-right">
                                <p class="text-sm text-slate-500">{{ number_format($account['credits']) }} credits</p>
                                <p class="text-sm text-slate-500">{{ number_format($account['companies']) }} brands</p>
                            </div>
                        </div>

                        <div class="mt-5 grid gap-3 sm:grid-cols-3">
                            <div class="rounded-[1.2rem] border border-blue-100 bg-blue-50/60 px-4 py-3">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-600">Audience</p>
                                <p class="mt-2 text-xl font-bold text-slate-950">{{ number_format($account['contacts']) }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $account['contact_share'] }}% of total contacts</p>
                            </div>
                            <div class="rounded-[1.2rem] border border-cyan-100 bg-cyan-50/60 px-4 py-3">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-cyan-700">Campaigns</p>
                                <p class="mt-2 text-xl font-bold text-slate-950">{{ number_format($account['campaigns']) }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $account['campaign_share'] }}% of total campaigns</p>
                            </div>
                            <div class="rounded-[1.2rem] border border-emerald-100 bg-emerald-50/60 px-4 py-3">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-emerald-700">Delivery</p>
                                <p class="mt-2 text-xl font-bold text-slate-950">{{ $account['delivery_rate'] }}%</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $account['sent_share'] }}% of total sent</p>
                            </div>
                        </div>

                        <div class="mt-5 grid gap-3 sm:grid-cols-5">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Lists</p>
                                <p class="mt-2 text-lg font-semibold text-slate-900">{{ number_format($account['lists']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Templates</p>
                                <p class="mt-2 text-lg font-semibold text-slate-900">{{ number_format($account['templates']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Campaigns</p>
                                <p class="mt-2 text-lg font-semibold text-slate-900">{{ number_format($account['campaigns']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Sent</p>
                                <p class="mt-2 text-lg font-semibold text-emerald-700">{{ number_format($account['sent']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Bounced</p>
                                <p class="mt-2 text-lg font-semibold text-fuchsia-700">{{ number_format($account['bounced']) }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <x-card title="Recent Client Workspaces" description="Newest client accounts with delivery and brand footprint details.">
        <div class="grid gap-3 xl:grid-cols-2">
            @forelse ($recentClients as $client)
                @php
                    $statusClasses = $client->status === 'active'
                        ? 'bg-emerald-100 text-emerald-700'
                        : 'bg-rose-100 text-rose-700';
                @endphp
                <div class="rounded-[1.6rem] border border-blue-100 bg-gradient-to-br from-white to-blue-50/80 p-4 shadow-sm shadow-blue-100/50">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-semibold text-slate-900">{{ $client->company_name ?: $client->name }}</p>
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">{{ str($client->status ?: 'active')->headline() }}</span>
                            </div>
                            <p class="mt-1 text-sm text-slate-500">{{ $client->organization ?: $client->name }} | {{ $client->email }}</p>
                            <p class="mt-2 text-xs uppercase tracking-[0.24em] text-blue-600">{{ $client->mailSetting?->driver ?? config('mail.default') }} mailer</p>
                        </div>
                        <div class="text-right text-sm text-slate-600">
                            <p>{{ number_format((int) ($client->credits ?? 0)) }} credits</p>
                            <p class="mt-1 text-xs text-slate-500">{{ number_format((int) ($client->company_profiles_count ?? 0)) }} brands</p>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-4">
                        <div class="rounded-[1.2rem] bg-white/80 px-3 py-3">
                            <p class="text-xs uppercase tracking-[0.22em] text-slate-400">Contacts</p>
                            <p class="mt-2 text-lg font-semibold text-slate-900">{{ number_format($client->email_contacts_count) }}</p>
                        </div>
                        <div class="rounded-[1.2rem] bg-white/80 px-3 py-3">
                            <p class="text-xs uppercase tracking-[0.22em] text-slate-400">Lists</p>
                            <p class="mt-2 text-lg font-semibold text-slate-900">{{ number_format($client->email_lists_count) }}</p>
                        </div>
                        <div class="rounded-[1.2rem] bg-white/80 px-3 py-3">
                            <p class="text-xs uppercase tracking-[0.22em] text-slate-400">Templates</p>
                            <p class="mt-2 text-lg font-semibold text-slate-900">{{ number_format($client->email_templates_count) }}</p>
                        </div>
                        <div class="rounded-[1.2rem] bg-white/80 px-3 py-3">
                            <p class="text-xs uppercase tracking-[0.22em] text-slate-400">Campaigns</p>
                            <p class="mt-2 text-lg font-semibold text-slate-900">{{ number_format($client->email_campaigns_count) }}</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.clients.show', $client->id) }}" class="mt-4 inline-flex rounded-full border border-blue-200 bg-white px-4 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">Open client details</a>
                </div>
            @empty
                <div class="rounded-[1.6rem] border border-dashed border-blue-200 px-5 py-8 text-center text-slate-500 xl:col-span-2">No client workspaces available yet.</div>
            @endforelse
        </div>
        @if ($hasMoreClients)
            <div class="mt-5 flex justify-end">
                <a href="{{ route('admin.clients') }}" class="inline-flex rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                    See more clients
                </a>
            </div>
        @endif
    </x-card>

    <x-card title="Recent Campaigns" description="Platform-wide delivery activity with campaign health and progress.">
        <x-table>
            <table class="min-w-full divide-y divide-blue-100 text-sm">
                <thead class="bg-blue-50/80 text-left text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Client</th>
                        <th class="px-4 py-3 font-semibold">Template</th>
                        <th class="px-4 py-3 font-semibold">From Email</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Volume</th>
                        <th class="px-4 py-3 font-semibold">Progress</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 bg-white/90">
                    @forelse ($recentCampaigns as $campaign)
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
                                <p class="mt-1 text-xs text-slate-500">{{ $campaign->emailList?->name ?? 'List removed' }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ $campaign->template?->title ?? 'Template removed' }}</td>
                            <td class="px-4 py-4">
                                <p class="break-all font-semibold text-slate-900">{{ $campaign->from_address ?: 'No sender recorded' }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">{{ str($campaign->status)->headline() }}</span>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                <p><span class="font-semibold text-emerald-700">{{ number_format($campaign->sent_recipients_count) }}</span> sent</p>
                                <p class="mt-1"><span class="font-semibold text-fuchsia-700">{{ number_format($campaign->bounced_recipients_count) }}</span> bounced</p>
                            </td>
                            <td class="px-4 py-4">
                                <div class="h-2.5 overflow-hidden rounded-full bg-blue-100">
                                    <div class="h-full rounded-full bg-gradient-to-r from-cyan-400 to-blue-600" style="width: {{ $campaign->progress_percentage }}%"></div>
                                </div>
                                <p class="mt-2 text-xs font-semibold text-slate-600">{{ $campaign->progress_percentage }}% processed</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">No campaign activity recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-table>
    </x-card>
</div>
