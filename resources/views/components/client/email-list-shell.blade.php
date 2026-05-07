@props([
    'title',
    'description' => null,
    'eyebrow' => null,
])

<div {{ $attributes->class('space-y-6') }}>
    <div class="flex flex-col gap-4 rounded-[2rem] border border-blue-100 bg-white/85 p-6 shadow-lg shadow-blue-100/50 ring-1 ring-white/70 lg:flex-row lg:items-end lg:justify-between">
        <div class="max-w-4xl">
            @if ($eyebrow)
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">{{ $eyebrow }}</p>
            @endif

            <h2 class="mt-3 font-display text-3xl font-bold text-slate-900">{{ $title }}</h2>

            @if ($description)
                <p class="mt-3 text-sm leading-7 text-slate-600">{{ $description }}</p>
            @endif
        </div>

        @isset($actions)
            <div class="flex flex-wrap gap-3">
                {{ $actions }}
            </div>
        @endisset
    </div>

    {{ $slot }}
</div>
