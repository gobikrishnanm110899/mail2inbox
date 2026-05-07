@props([
    'name',
    'title' => 'Modal',
])

<div x-show="{{ $name }}" class="fixed inset-0 z-50 flex items-center justify-center bg-blue-950/30 p-4">
    <div class="w-full max-w-2xl rounded-[1.8rem] border border-blue-100 bg-white/95 p-6 shadow-2xl shadow-blue-200/60 backdrop-blur">
        <div class="mb-4 flex items-center justify-between gap-4">
            <h3 class="font-display text-xl font-bold text-slate-900">{{ $title }}</h3>
            {{ $header ?? '' }}
        </div>

        <div>
            {{ $slot }}
        </div>
    </div>
</div>
