@props(['title' => null, 'description' => null, 'eyebrow' => null])

@php($hasTitle = $title !== null && $title !== '')

<div {{ $attributes->class('rounded-[1.8rem] border border-blue-100 bg-white/80 p-6 shadow-lg shadow-blue-100/50 ring-1 ring-white/70 backdrop-blur') }}>
    @if ($eyebrow || $hasTitle || $description)
        <div class="mb-5">
            @if ($eyebrow)
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">{{ $eyebrow }}</p>
            @endif
            @if ($hasTitle)
                <h3 class="mt-2 font-display text-xl font-bold text-slate-900">{{ $title }}</h3>
            @endif
            @if ($description)
                <p class="mt-2 text-sm leading-6 text-slate-600">{{ $description }}</p>
            @endif
        </div>
    @endif

    {{ $slot }}
</div>
