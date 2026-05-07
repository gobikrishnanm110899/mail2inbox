<div class="relative isolate min-h-[calc(100vh-16rem)] overflow-hidden px-4 py-8 sm:px-6 lg:px-8">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top,_rgba(255,255,255,0.88),_rgba(219,234,254,0.52)_42%,_rgba(191,219,254,0.28)_100%)]"></div>
    <div class="pointer-events-none absolute inset-x-10 top-12 h-48 rounded-full bg-cyan-200/40 blur-3xl"></div>

    <div class="relative mx-auto flex min-h-[calc(100vh-18rem)] w-full max-w-5xl items-center justify-center">
        <div class="w-full max-w-4xl space-y-5">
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

        @if ($templates->isEmpty() || $lists->isEmpty())
            <div class="rounded-[2.4rem] border border-blue-100/80 bg-white/95 p-8 shadow-[0_35px_90px_-30px_rgba(37,99,235,0.35)] ring-1 ring-white/80 backdrop-blur-xl sm:p-10">
                <div class="mb-6 flex items-center justify-end">
                    <a href="{{ route('client.campaigns') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-blue-100 bg-blue-50/70 text-slate-500 transition hover:border-blue-200 hover:bg-white hover:text-slate-700" aria-label="Close">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </a>
                </div>

                <div class="space-y-4 text-center text-sm text-slate-600">
                    @if ($templates->isEmpty())
                        <p>No drafts are ready yet.</p>
                        <div>
                            <x-button :href="route('client.templates.create')">Create template</x-button>
                        </div>
                    @endif

                    @if ($lists->isEmpty())
                        <p>No audience lists are available yet.</p>
                        <div>
                            <x-button :href="route('client.lists')" variant="secondary">Open lists</x-button>
                        </div>
                    @endif
                </div>
            </div>
        @else
            <div class="rounded-[2.4rem] border border-blue-100/80 bg-white/95 p-8 shadow-[0_35px_90px_-30px_rgba(37,99,235,0.35)] ring-1 ring-white/80 backdrop-blur-xl sm:p-10">
                <div class="mb-6 flex items-center justify-end">
                    <a href="{{ route('client.campaigns') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-blue-100 bg-blue-50/70 text-slate-500 transition hover:border-blue-200 hover:bg-white hover:text-slate-700" aria-label="Close">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </a>
                </div>

                <form wire:submit="saveDraft" data-confirm="{{ $editingCampaign ? 'Update this campaign draft?' : 'Save this campaign draft?' }}" class="space-y-6">
                    <div>
                        <label class="text-sm font-medium text-slate-700">Campaign name</label>
                        <input wire:model.live="launchForm.campaignName" type="text" placeholder="April launch multi-list send" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                        @error('launchForm.campaignName') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium text-slate-700">Template</label>
                        <select wire:model.live="launchForm.templateId" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                            <option value="">Select a draft</option>
                            @foreach ($templates as $template)
                                <option value="{{ $template->id }}">{{ $template->title }} ({{ $template->subject }})</option>
                            @endforeach
                        </select>
                        @error('launchForm.templateId') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-[1.5rem] border border-blue-100 bg-blue-50/40 p-4">
                        <label class="text-sm font-medium text-slate-700">Send schedule</label>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <label class="flex items-center gap-3 rounded-2xl border border-blue-100 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
                                <input wire:model.live="launchForm.sendMode" type="radio" value="manual" class="h-4 w-4 border-blue-300 text-blue-600 focus:ring-blue-500">
                                Manual start
                            </label>
                            <label class="flex items-center gap-3 rounded-2xl border border-blue-100 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
                                <input wire:model.live="launchForm.sendMode" type="radio" value="scheduled" class="h-4 w-4 border-blue-300 text-blue-600 focus:ring-blue-500">
                                Schedule later
                            </label>
                        </div>

                        @if ($launchForm->sendMode === 'scheduled')
                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="text-sm font-medium text-slate-700">Schedule date</label>
                                    <input wire:model.live="launchForm.scheduledDate" type="date" min="{{ $minScheduleDate }}" class="mt-2 w-full rounded-2xl border-blue-200 bg-white">
                                    @error('launchForm.scheduledDate') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-slate-700">Schedule time</label>
                                    <input wire:model.live="launchForm.scheduledTime" type="time" class="mt-2 w-full rounded-2xl border-blue-200 bg-white">
                                    @error('launchForm.scheduledTime') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                                    @error('scheduledTime') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="grid gap-5 lg:grid-cols-2 lg:items-start">
                        <div class="rounded-[1.5rem] border border-blue-100 bg-blue-50/40 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <label class="text-sm font-medium text-slate-700">From email</label>
                                    <p class="mt-1 text-xs text-slate-500">Brand domain: <span class="font-semibold text-slate-700">{{ $brandDomain ?: '-' }}</span></p>
                                </div>
                                <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-blue-700 ring-1 ring-blue-100">
                                    {{ number_format($senderEmails->where('is_approved', true)->count()) }} approved
                                </span>
                            </div>

                            <div class="mt-3 h-72 space-y-2 overflow-y-auto pr-1">
                                @forelse ($senderEmails as $fromEmail)
                                    <label class="flex items-start gap-3 rounded-2xl border px-4 py-3 text-sm {{ $fromEmail->is_approved ? 'border-blue-100 bg-white text-slate-700' : 'border-amber-100 bg-amber-50/70 text-slate-500' }}">
                                        <input wire:model.live="launchForm.fromAddress" type="radio" value="{{ $fromEmail->from_address }}" @disabled(! $fromEmail->is_approved) class="mt-0.5 h-4 w-4 border-blue-300 text-blue-600 focus:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-40">
                                        <span class="min-w-0 flex-1">
                                            <span class="block break-all font-semibold text-slate-900">{{ $fromEmail->from_address }}</span>
                                            <span class="mt-1 inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $fromEmail->is_approved ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-100' }}">
                                                {{ $fromEmail->is_approved ? 'Approved for sending' : 'Pending admin approval' }}
                                            </span>
                                        </span>
                                    </label>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-blue-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
                                        No from emails are saved for this brand.
                                    </div>
                                @endforelse
                            </div>
                            @error('launchForm.fromAddress') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="rounded-[1.5rem] border border-blue-100 bg-blue-50/40 p-4">
                            <div class="flex items-center justify-between gap-3">
                                <label class="text-sm font-medium text-slate-700">Audience lists</label>
                                <span class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">{{ count($launchForm->listIds) }} selected</span>
                            </div>
                            <div class="mt-3 rounded-2xl border {{ $selectedAudienceCount > $availableCredits ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-blue-100 bg-white text-slate-600' }} px-4 py-3 text-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <span>Selected rows</span>
                                    <strong>{{ number_format($selectedAudienceCount) }}</strong>
                                </div>
                                <div class="mt-1 flex items-center justify-between gap-3">
                                    <span>Available credits</span>
                                    <strong>{{ number_format($availableCredits) }}</strong>
                                </div>
                                @if ($selectedAudienceCount > $availableCredits)
                                    <p class="mt-2 text-xs font-semibold">Selected audience is higher than your available credits.</p>
                                @endif
                            </div>

                            <div class="mt-3 h-72 space-y-2 overflow-y-auto pr-1">
                                @foreach ($lists as $list)
                                    <label class="flex items-start gap-3 rounded-2xl border border-blue-100 bg-white px-4 py-3 text-sm text-slate-700">
                                        <input wire:model.live="launchForm.listIds" type="checkbox" value="{{ $list->id }}" class="mt-0.5 h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500">
                                        <span>
                                            <span class="block font-semibold text-slate-900">{{ $list->name }}</span>
                                            <span class="mt-1 block text-xs text-slate-500">{{ number_format((int) ($list->contacts_count ?? 0)) }} rows</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('launchForm.listIds') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                            @error('launchForm.listIds.*') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <input wire:model.live.debounce.400ms="launchForm.launchBatchSize" type="hidden">
                    @error('launchForm.launchBatchSize') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror

                    @if ($editingCampaign)
                        <div class="rounded-[1.4rem] border border-blue-100 bg-blue-50/50 px-4 py-4 text-sm text-slate-600">
                            This campaign is in draft setup mode. Save your changes here, then start the send separately from the campaign library or detail page.
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-3 pt-1">
                        <button type="submit" @disabled($senderEmails->where('is_approved', true)->isEmpty() || $selectedAudienceCount > $availableCredits) class="inline-flex items-center justify-center rounded-full bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-500 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none">
                            {{ $launchForm->sendMode === 'scheduled' ? ($editingCampaign ? 'Update schedule' : 'Save schedule') : ($editingCampaign ? 'Update draft' : 'Save draft') }}
                        </button>
                        <x-button :href="route('client.campaigns')" variant="secondary">Back to campaigns</x-button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>
