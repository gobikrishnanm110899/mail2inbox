<div class="space-y-6">
    <x-card title="Search Unsubscribed Emails">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search email or template" class="w-full rounded-2xl border-blue-200 bg-blue-50/60">
    </x-card>

    <x-card title="Unsubscribe Records">
        @if ($logs->isEmpty())
            <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-10 text-center text-sm text-slate-500">
                @if ($normalizedSearch !== '')
                    No unsubscribed emails matched "{{ $normalizedSearch }}".
                @else
                    No unsubscribe records yet.
                @endif
            </div>
        @else
            <x-table>
                <table class="min-w-full divide-y divide-blue-100 text-sm">
                    <thead class="bg-blue-50/80 text-left text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Email</th>
                            <th class="px-4 py-3 font-semibold">Brand</th>
                            <th class="px-4 py-3 font-semibold">Template</th>
                            <th class="px-4 py-3 font-semibold">Removed Lists</th>
                            <th class="px-4 py-3 font-semibold">Unsubscribed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white/90">
                        @foreach ($logs as $log)
                            <tr>
                                <td class="px-4 py-4 font-semibold text-slate-900">{{ $log->email }}</td>
                                <td class="px-4 py-4 text-slate-600">{{ $log->company?->name ?? '-' }}</td>
                                <td class="px-4 py-4 text-slate-600">{{ $log->template?->title ?? 'Template removed' }}</td>
                                <td class="px-4 py-4 text-slate-600">{{ number_format($log->removed_lists_count) }}</td>
                                <td class="px-4 py-4 text-slate-600">{{ optional($log->unsubscribed_at)->format('d M Y, h:i A') ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-table>

            <div class="mt-4">{{ $logs->links() }}</div>
        @endif
    </x-card>
</div>
