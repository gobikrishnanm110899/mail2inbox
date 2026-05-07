<div class="space-y-6">
    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    <x-card title="Enquiries">
        <div class="grid gap-4 lg:grid-cols-[1fr_18rem] lg:items-end">
            <label class="space-y-2 text-sm font-medium text-slate-700">
                <span>Search</span>
                <input wire:model.live="search" type="text" placeholder="Organisation, contact, email, phone, or message"
                    class="w-full rounded-[1.2rem] border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
            </label>

            <div class="rounded-[1.2rem] border border-amber-200 bg-amber-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-amber-700">New Enquiries</p>
                <p class="mt-1 text-2xl font-bold text-slate-950">{{ number_format($newCount) }}</p>
            </div>
        </div>
    </x-card>

    <div class="space-y-4 lg:hidden">
        @forelse ($enquiries as $enquiry)
            <div class="rounded-[1.4rem] border border-blue-100 bg-white/90 px-4 py-4 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-slate-950">{{ $enquiry->organisation_name }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $enquiry->contact_email }}</p>
                    </div>
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $enquiry->status === 'new' ? 'bg-amber-50 text-amber-700 ring-amber-100' : 'bg-emerald-50 text-emerald-700 ring-emerald-100' }}">
                        {{ str($enquiry->status)->headline() }}
                    </span>
                </div>

                <div class="mt-4 grid gap-3 text-sm text-slate-600 sm:grid-cols-2">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Contact</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $enquiry->contact_name ?: '-' }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $enquiry->phone ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Submitted</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $enquiry->created_at?->format('d M Y, h:i A') }}</p>
                    </div>
                </div>

                @if ($enquiry->message)
                    <p class="mt-4 text-sm leading-6 text-slate-600">{{ $enquiry->message }}</p>
                @endif

                @if ($enquiry->status === 'new')
                    <button wire:click="markContacted({{ $enquiry->id }})" type="button"
                        class="mt-4 inline-flex rounded-full border border-emerald-200 bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700">
                        Mark contacted
                    </button>
                @endif
            </div>
        @empty
            <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-8 text-center text-sm text-slate-500">
                No enquiries found.
            </div>
        @endforelse
    </div>

    <div class="hidden lg:block">
        <x-table>
            <table class="min-w-full divide-y divide-blue-100 text-sm">
                <thead class="bg-blue-50/80 text-left text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Organisation</th>
                        <th class="px-4 py-3 font-semibold">Contact</th>
                        <th class="px-4 py-3 font-semibold">Message</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Submitted</th>
                        <th class="px-4 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50 bg-white/90 align-top">
                    @forelse ($enquiries as $enquiry)
                        <tr>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-900">{{ $enquiry->organisation_name }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-900">{{ $enquiry->contact_name ?: '-' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $enquiry->contact_email }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $enquiry->phone ?: '-' }}</p>
                            </td>
                            <td class="max-w-md px-4 py-4 text-slate-600">
                                {{ $enquiry->message ? str($enquiry->message)->limit(180) : '-' }}
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $enquiry->status === 'new' ? 'bg-amber-50 text-amber-700 ring-amber-100' : 'bg-emerald-50 text-emerald-700 ring-emerald-100' }}">
                                    {{ str($enquiry->status)->headline() }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ $enquiry->created_at?->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-4">
                                @if ($enquiry->status === 'new')
                                    <button wire:click="markContacted({{ $enquiry->id }})" type="button"
                                        class="inline-flex rounded-full border border-emerald-200 bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                                        Mark contacted
                                    </button>
                                @else
                                    <span class="text-xs font-semibold text-slate-400">No action</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">No enquiries found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-table>
    </div>

    <div class="mt-4">
        {{ $enquiries->links() }}
    </div>
</div>
