@extends('layouts.app')

@section('body-class', 'bg-[#edf6ff] text-slate-900')

@section('body')
    @php($account = auth('client')->user())
    @php($client = auth('client')->check() && session('active_company_id') ? \App\Models\Company::query()->find(session('active_company_id')) : null)
    @php($brands = $account ? $account->companyProfiles()->orderBy('name')->orderBy('id')->get(['id', 'name']) : collect())
    @php($activeBrandId = (int) ($client?->id ?? session('active_company_id') ?? 0))
    @php($nextBrand = $brands->where('id', '!=', $activeBrandId)->first())
    @php($accountEmail = session('client_account_email') ?: $account?->email)
    @php($accountPhone = session('client_account_phone'))
    @php($companyEmail = $client?->company_email)
    @php($hideBrandSwitch = request()->routeIs([
        'client.dashboard',
        'client.subscription',
        'client.billings',
        'client.history',
        'client.unsubscribed',
        'client.settings',
    ]))

    <div class="min-h-screen lg:flex lg:h-screen lg:overflow-hidden">
        <x-sidebar-client />

        <div class="flex min-w-0 flex-1 flex-col bg-[radial-gradient(circle_at_top_right,_rgba(56,189,248,0.18),_transparent_24%),linear-gradient(180deg,_rgba(255,255,255,0.72),_rgba(219,234,254,0.48))] lg:h-screen lg:overflow-y-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
            <header class="border-b border-blue-100 bg-white/70 backdrop-blur-xl lg:sticky lg:top-0 lg:z-20">
                <div class="flex items-center justify-between gap-4 px-6 py-4 lg:px-8">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-600">Client Panel</p>
                        <h1 class="mt-2 font-display text-2xl font-bold text-slate-900">{{ $client?->company_name ?? $account?->name }}</h1>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-3">
                        @if (! $hideBrandSwitch && $brands->count() === 2 && $nextBrand)
                            <form method="POST" action="{{ route('client.brands.switch', ['brand' => $nextBrand->id]) }}" data-confirm="Switch to this brand workspace?">
                                @csrf
                                <button type="submit" class="inline-flex items-center justify-center rounded-full border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 transition hover:border-blue-400 hover:text-blue-900">
                                    Switch brand
                                </button>
                            </form>
                        @elseif (! $hideBrandSwitch && $brands->count() > 2)
                            <form method="POST" action="{{ route('client.brands.switch', ['brand' => $activeBrandId ?: $brands->first()->id]) }}" data-brand-switch-form>
                                @csrf
                                <div class="relative inline-flex items-center">
                                    <select name="brand_select" aria-label="Switch brand" class="appearance-none rounded-full border border-blue-200 bg-white py-2 pl-4 pr-10 text-sm font-semibold text-blue-700 outline-none transition hover:border-blue-400 focus:border-blue-400 focus:ring-2 focus:ring-blue-100" style="-webkit-appearance: none; -moz-appearance: none; appearance: none; background-image: none;" data-brand-switch-select>
                                        @foreach ($brands as $brand)
                                            <option value="{{ route('client.brands.switch', ['brand' => $brand->id]) }}" @selected((int) $brand->id === $activeBrandId)>
                                                {{ $brand->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <svg class="pointer-events-none absolute right-4 h-4 w-4 text-blue-700" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                    </svg>
                                </div>
                            </form>
                        @endif
                        <div class="rounded-[1.6rem] border border-red-200 bg-red-50 px-5 py-3 text-right shadow-sm shadow-red-100/70">
                            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-red-600">Current Credits</p>
                            <p class="mt-1 text-3xl font-bold leading-none text-red-700">{{ number_format($account?->credits ?? 0) }}</p>
                            <p class="mt-1 text-xs font-semibold text-red-500">credits available</p>
                        </div>

                        <div class="rounded-[1.6rem] border border-blue-100 bg-blue-50/80 px-4 py-3 text-right text-sm text-slate-600">
                            <p class="font-semibold text-slate-800">{{ $accountEmail }}</p>
                            @if ($accountPhone)
                                <p class="text-xs text-slate-500">{{ $accountPhone }}</p>
                            @endif
                            @if ($companyEmail && $companyEmail !== $accountEmail)
                                <p class="text-xs text-slate-500">{{ $companyEmail }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </header>

            <div class="flex-1 p-6 lg:p-8">
                {{ $slot }}
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('change', function (event) {
            const select = event.target.closest('[data-brand-switch-select]');

            if (!select) {
                return;
            }

            const form = select.closest('[data-brand-switch-form]');

            if (!form || !select.value) {
                return;
            }

            form.action = select.value;
            window.appConfirm('Switch to this brand workspace?', () => form.submit());
        });
    </script>
@endsection
