<div class="flex min-h-[70vh] items-center justify-center px-4 py-12">
    <div class="w-full max-w-lg rounded-[1.6rem] border {{ $successful ? 'border-emerald-200 bg-emerald-50' : 'border-rose-200 bg-rose-50' }} px-6 py-8 text-center shadow-xl shadow-blue-100/60">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] {{ $successful ? 'text-emerald-700' : 'text-rose-700' }}">
            Email Preferences
        </p>
        <h1 class="mt-4 text-2xl font-bold {{ $successful ? 'text-emerald-900' : 'text-rose-900' }}">
            {{ $message }}
        </h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">
            @if ($successful)
                Your email address was removed from this sender's lists. This window will try to close automatically.
            @else
                The link could not be verified. You can close this window.
            @endif
        </p>
        <button type="button" onclick="window.close()" class="mt-6 inline-flex rounded-full border border-blue-200 bg-white px-5 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
            Close window
        </button>
    </div>
</div>

@if ($successful)
    <script>
        setTimeout(function () {
            window.close();
        }, 2000);
    </script>
@endif
