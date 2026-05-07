<div class="space-y-6">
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
                <h3 class="mt-2 font-display text-xl font-bold text-slate-900">Campaign credit usage</h3>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="rounded-[1.2rem] border border-blue-100 bg-blue-50 px-4 py-3 text-right">
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-blue-600">Current total credits</p>
                    <p class="mt-1 text-2xl font-bold text-slate-950">{{ number_format($summary['current_credits']) }}</p>
                </div>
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
                        <th class="px-4 py-3">Brand</th>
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
                        <tr>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-900">{{ $this->campaignLabel($campaign) }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $campaign->template?->title ?? 'Template removed' }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ $campaign->emailList?->name ?? 'Multiple lists or list removed' }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ $campaign->client?->name ?? '-' }}</td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $this->statusClasses($campaign->status) }}">{{ str($campaign->status)->headline() }}</span>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                <p><span class="font-semibold text-emerald-700">{{ number_format((int) $campaign->sent_recipients_count) }}</span> sent</p>
                                <p class="mt-1"><span class="font-semibold text-rose-700">{{ number_format((int) $campaign->failed_recipients_count) }}</span> failed</p>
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
