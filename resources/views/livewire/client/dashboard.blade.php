<div class="space-y-7">
    @if ($requiresAccountProfile)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/35 px-4 py-8">
            <div class="w-full max-w-2xl rounded-[2rem] border border-blue-100 bg-white p-6 shadow-2xl shadow-blue-200/60">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Client Details</p>
                    <h3 class="mt-2 font-display text-2xl font-bold text-slate-950">Complete client details first</h3>
                    <p class="mt-3 text-sm leading-6 text-slate-500">This step is mandatory before brand creation. Organization, address, and phone are required. GST is optional.</p>
                </div>

                <form wire:submit="saveAccountProfile" data-confirm="Save client profile details?" class="mt-6 space-y-5">
                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium text-slate-700">Client Name</label>
                            <input wire:model.live="account_name" type="text" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                            @error('account_name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-medium text-slate-700">Organization Name</label>
                            <input wire:model.live="organization_name" type="text" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                            @error('organization_name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium text-slate-700">Client Email</label>
                            <input wire:model.live="account_email" type="email" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                            @error('account_email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-medium text-slate-700">Phone Number</label>
                            <input wire:model.live="client_phone" type="text" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                            @error('client_phone') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-medium text-slate-700">GST Number</label>
                            <input wire:model.live="client_gst_number" type="text" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60" placeholder="Optional">
                            @error('client_gst_number') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700">Address</label>
                        <textarea wire:model.live="client_address" rows="4" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60"></textarea>
                        @error('client_address') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <x-button type="submit">Save client details</x-button>
                </form>
            </div>
        </div>
    @endif

    <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Lists', 'value' => $stats['lists'], 'tone' => 'blue'],
            ['label' => 'Templates', 'value' => $stats['templates'], 'tone' => 'slate'],
            ['label' => 'Campaigns', 'value' => $stats['campaigns'], 'tone' => 'cyan'],
            ['label' => 'Sent', 'value' => $stats['sent'], 'tone' => 'emerald'],
            ['label' => 'Pending', 'value' => $stats['pending'], 'tone' => 'amber'],
            ['label' => 'Invalid', 'value' => $stats['invalid'], 'tone' => 'orange'],
            ['label' => 'Failed', 'value' => $stats['failed'], 'tone' => 'rose'],
        ] as $stat)
            @php
                $toneClasses = match ($stat['tone']) {
                    'emerald' => 'border-emerald-100 bg-emerald-50/70 text-emerald-700',
                    'amber' => 'border-amber-100 bg-amber-50/80 text-amber-700',
                    'orange' => 'border-orange-100 bg-orange-50/80 text-orange-700',
                    'rose' => 'border-rose-100 bg-rose-50/80 text-rose-700',
                    'cyan' => 'border-cyan-100 bg-cyan-50/80 text-cyan-700',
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

    @if ($companiesSummary->isNotEmpty())
        <section class="rounded-[1.8rem] border border-blue-100 bg-white p-6 shadow-lg shadow-blue-100/40">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.32em] text-blue-600">Brand Breakdown</p>
                    <h3 class="mt-2 font-display text-2xl font-bold text-slate-950">Per-brand totals and percentages</h3>
                </div>
            </div>

            <div class="mt-6 grid gap-4 xl:grid-cols-2">
                @foreach ($companiesSummary as $companySummary)
                    <div class="rounded-[1.5rem] border {{ $companySummary['is_active'] ? 'border-blue-200 bg-blue-50/40' : 'border-blue-100 bg-white' }} p-5 shadow-sm shadow-blue-100/40">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-display text-2xl font-bold text-slate-950">{{ $companySummary['name'] }}</p>
                                    @if ($companySummary['is_active'])
                                    <span class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-700">Active brand</span>
                                    @endif
                                </div>
                                <p class="mt-2 text-sm text-slate-600">{{ $companySummary['contact_person'] }} | {{ $companySummary['email'] }}</p>
                            </div>

                            <div class="grid gap-2 sm:text-right">
                                <p class="text-sm text-slate-500">{{ number_format($companySummary['credits']) }} credits</p>
                            </div>
                        </div>

                        <div class="mt-5 grid gap-3 sm:grid-cols-3">
                            <div class="rounded-[1.2rem] border border-blue-100 bg-blue-50/60 px-4 py-3">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-600">Audience</p>
                                <p class="mt-2 text-xl font-bold text-slate-950">{{ number_format($companySummary['contacts']) }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $companySummary['contact_share'] }}% of total contacts</p>
                            </div>
                            <div class="rounded-[1.2rem] border border-cyan-100 bg-cyan-50/60 px-4 py-3">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-cyan-700">Campaigns</p>
                                <p class="mt-2 text-xl font-bold text-slate-950">{{ number_format($companySummary['campaigns']) }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $companySummary['campaign_share'] }}% of total campaigns</p>
                            </div>
                            <div class="rounded-[1.2rem] border border-emerald-100 bg-emerald-50/60 px-4 py-3">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-emerald-700">Delivery</p>
                                <p class="mt-2 text-xl font-bold text-slate-950">{{ $companySummary['delivery_rate'] }}%</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $companySummary['sent_share'] }}% of total sent</p>
                            </div>
                        </div>

                        <div class="mt-5 grid gap-3 sm:grid-cols-4">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Lists</p>
                                <p class="mt-2 text-lg font-semibold text-slate-900">{{ number_format($companySummary['lists']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Templates</p>
                                <p class="mt-2 text-lg font-semibold text-slate-900">{{ number_format($companySummary['templates']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Sent</p>
                                <p class="mt-2 text-lg font-semibold text-emerald-700">{{ number_format($companySummary['sent']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Issues</p>
                                <p class="mt-2 text-lg font-semibold text-rose-700">{{ number_format($companySummary['failed'] + $companySummary['invalid']) }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
