@props([
    'title',
    'description' => null,
    'eyebrow' => null,
    'closeAction' => null,
    'maxWidth' => 'max-w-[600px]',
    'panelClass' => '',
    'bodyClass' => '',
])

<div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-8">
    @if ($closeAction)
        <button wire:click="{{ $closeAction }}" type="button" class="absolute inset-0 bg-slate-950/45" aria-label="Close modal"></button>
    @else
        <div class="absolute inset-0 bg-slate-950/45"></div>
    @endif

    <div class="relative w-full {{ $maxWidth }} rounded-[2rem] border border-blue-100 bg-white p-6 shadow-2xl shadow-blue-200/60 {{ $panelClass }}">
        <div class="flex items-start justify-between gap-4">
            <div>
                @if ($eyebrow)
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">{{ $eyebrow }}</p>
                @endif

                <h3 class="mt-2 font-display text-2xl font-bold text-slate-900">{{ $title }}</h3>

                @if ($description)
                    <p class="mt-2 text-sm text-slate-600">{{ $description }}</p>
                @endif
            </div>

            @if ($closeAction)
                <button wire:click="{{ $closeAction }}" type="button" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-blue-100 bg-blue-50 text-slate-500 transition hover:border-blue-200 hover:bg-white hover:text-slate-900" aria-label="Close">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </button>
            @endif
        </div>

        <div class="mt-6 {{ $bodyClass }}">
            {{ $slot }}
        </div>
    </div>
</div>
