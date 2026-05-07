<div class="space-y-6">
    <div class="flex justify-end">
        <x-button :href="route('client.templates.create')">Create template</x-button>
    </div>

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

    <div class='rounded-[1.6rem] border border-blue-200 bg-gradient-to-r from-blue-50 via-white to-cyan-50 px-5 py-4 shadow-sm shadow-blue-100/60'>
        <div class='flex flex-wrap items-start justify-between gap-4'>
            <div>
                <p class='text-xs font-semibold uppercase tracking-[0.24em] text-blue-600'>Template List</p>
                <p class='text-sm font-semibold text-slate-900'>Rebuilt rich email editor</p>
            </div>
            <div class='flex flex-wrap gap-2 text-xs font-semibold'>
                <a href="{{ route('client.campaigns') }}" class='rounded-full bg-blue-600 px-3 py-1 text-white shadow-sm shadow-blue-200/70 transition hover:bg-blue-700'>Open send center</a>
                <span class='rounded-full bg-blue-100 px-3 py-1 text-blue-700'>{{ number_format($stats['drafts']) }} templates</span>
                <span class='rounded-full bg-emerald-100 px-3 py-1 text-emerald-700'>{{ number_format($stats['ready']) }} ready</span>
                <span class='rounded-full bg-amber-100 px-3 py-1 text-amber-700'>{{ number_format($stats['locked']) }} locked</span>
                <span class='rounded-full bg-cyan-100 px-3 py-1 text-cyan-700'>Unsubscribe required</span>
            </div>
        </div>
    </div>

    <x-card title='Template Library'>
        <div class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="w-full lg:max-w-md">
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search name or subject" class="w-full rounded-2xl border-blue-200 bg-blue-50/60">
            </div>
            <div class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <span class="rounded-full bg-blue-50 px-3 py-1 text-blue-700">{{ number_format($templates->total()) }} results</span>

            </div>
        </div>

        @if ($templates->isEmpty())
            <div class="rounded-[1.5rem] border border-dashed border-blue-200 bg-blue-50/60 px-6 py-10 text-center text-sm text-slate-500">
                @if ($normalizedSearch !== '')
                    <p>No templates matched "{{ $normalizedSearch }}".</p>
                @else
                    <p>No templates yet. Start by creating your first email template.</p>
                @endif

                <div class="mt-5">
                    <x-button :href="route('client.templates.create')">Create template</x-button>
                </div>
            </div>
        @else
            <x-table>
                <table class="min-w-full divide-y divide-blue-100 text-sm">
                    <thead class="bg-blue-50/80 text-left text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Name</th>
                            <th class="px-4 py-3 font-semibold">Subject</th>
                            <th class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white/90">
                        @foreach ($templates as $template)
                            <tr wire:key="draft-row-{{ $template->id }}">
                                <td class="px-4 py-4 align-top">
                                    <p class="font-semibold text-slate-900">{{ $template->title }}</p>
                                    <p class="mt-2 text-xs text-slate-500">Updated {{ $template->updated_at?->diffForHumans() ?? 'recently' }}</p>
                                </td>
                                <td class="px-4 py-4 align-top">
                                    <p class="font-medium text-slate-800">{{ $template->subject }}</p>
                                </td>
                                <td class="px-4 py-4 align-top">
                                    <div class="flex flex-wrap justify-end gap-3">
                                        <a href="{{ route('client.templates.edit', ['template' => $template->id]) }}" class="text-sm font-semibold text-blue-700 transition hover:text-blue-900">Edit</a>
                                        <button wire:click="openDuplicateModal({{ $template->id }})" type="button" class="text-sm font-semibold text-cyan-700 transition hover:text-cyan-900">Duplicate</button>
                                        @if ($template->active_campaigns_count > 0)
                                            <button type="button" disabled class="cursor-not-allowed text-sm font-semibold text-slate-300">Locked</button>
                                        @else
                                            <button wire:click="deleteTemplate({{ $template->id }})" data-confirm="Delete this template?" type="button" class="text-sm font-semibold text-rose-600 transition hover:text-rose-700">Delete</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-table>

            <div class="mt-4">{{ $templates->links() }}</div>
        @endif
    </x-card>

    @if ($showDuplicateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 px-4 py-6">
            <div class="w-full max-w-xl rounded-[1.8rem] border border-blue-100 bg-white p-6 shadow-2xl shadow-blue-950/20">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Duplicate Template</p>
                        <h3 class="mt-2 font-display text-2xl font-bold text-slate-950">Save copied template</h3>
                    </div>
                    <button wire:click="closeDuplicateModal" type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-blue-100 bg-white text-slate-500 transition hover:border-blue-200 hover:bg-blue-50 hover:text-slate-700" aria-label="Close duplicate template modal">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="duplicateTemplate" class="mt-6 space-y-5">
                    <div>
                        <label class="text-sm font-medium text-slate-700">Template title</label>
                        <input wire:model.live="duplicateTitle" type="text" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                        @error('duplicateTitle') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-[1.2rem] border border-blue-100 bg-blue-50/60 px-4 py-3 text-sm text-slate-600">
                        The subject, body, sender overrides, and batch settings will be copied. You can keep this title or rename it before saving.
                    </div>

                    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button wire:click="closeDuplicateModal" type="button" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-5 py-2.5 text-sm font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                            Cancel
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="duplicateTemplate" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:bg-blue-700 disabled:cursor-wait disabled:opacity-70">
                            <span wire:loading.remove wire:target="duplicateTemplate">Save duplicate</span>
                            <span wire:loading wire:target="duplicateTemplate">Saving</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
