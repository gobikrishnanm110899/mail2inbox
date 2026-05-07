@php
    $items = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Clients', 'route' => 'admin.clients', 'icon' => 'clients'],
        ['label' => 'Enquiries', 'route' => 'admin.enquiries', 'icon' => 'enquiry'],
        ['label' => 'Pending Emails', 'route' => 'admin.pending-emails', 'icon' => 'pending'],
        ['label' => 'Campaigns', 'route' => 'admin.campaigns', 'icon' => 'campaign'],
        ['label' => 'Billings', 'route' => 'admin.billings', 'icon' => 'billing'],
        ['label' => 'Subscriptions', 'route' => 'admin.subscriptions', 'icon' => 'subscription'],
    ];

    $icons = [
        'dashboard' => '<path d="M3 13h8V3H3v10Zm10 8h8V3h-8v18ZM3 21h8v-6H3v6Z"/>',
        'clients' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
        'enquiry' => '<path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v8Z"/><path d="M9 9h6"/><path d="M9 13h4"/>',
        'pending' => '<path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/><path d="M18 18v4"/><path d="M16 20h4"/>',
        'mail' => '<path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/>',
        'campaign' => '<path d="m3 11 18-5v12L3 13v-2Z"/><path d="M11.6 16.8A3 3 0 0 1 6 15"/>',
        'billing' => '<path d="M4 7h16v10H4z"/><path d="M4 11h16"/><path d="M8 15h2"/>',
        'subscription' => '<path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-7"/><path d="M2 7h20v5H2z"/><path d="M12 22V7"/><path d="M12 7H7.5a2.5 2.5 0 1 1 2-4L12 7Z"/><path d="M12 7h4.5a2.5 2.5 0 1 0-2-4L12 7Z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    ];
@endphp

<aside class="w-full bg-[radial-gradient(circle_at_top,_rgba(56,189,248,0.2),_transparent_32%),linear-gradient(180deg,_#071a40_0%,_#0f2c73_100%)] text-blue-50 shadow-2xl shadow-blue-950/20 lg:flex lg:h-screen lg:w-72 lg:flex-col lg:overflow-y-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
    <div class="flex items-center justify-between px-6 py-5 lg:block lg:shrink-0">
        <a href="{{ route('admin.dashboard') }}" class="mti-sidebar-logo-frame">
            <img src="{{ asset('assets/images/logo-mail2inbox.png') }}" alt="{{ $appName }} logo">
            <p class="text-xs uppercase tracking-[0.28em] text-blue-200">Admin Console</p>
        </a>
    </div>

    <nav class="space-y-1 px-4 pb-6 lg:flex-1 lg:overflow-y-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
        @foreach ($items as $item)
            <a href="{{ route($item['route']) }}" class="flex items-center gap-3 rounded-[1.3rem] px-4 py-3 text-sm font-medium transition {{ request()->routeIs($item['route']) ? 'bg-white text-blue-900 shadow-xl shadow-blue-950/10' : 'text-blue-100 hover:bg-white/10 hover:text-white' }}">
                <span class="mti-sidebar-nav-icon"><svg viewBox="0 0 24 24">{!! $icons[$item['icon']] !!}</svg></span>
                {{ $item['label'] }}
            </a>
        @endforeach

        <a href="{{ route('logout') }}" data-confirm="Logout from the admin panel?" class="mt-6 flex items-center gap-3 rounded-[1.3rem] border border-rose-300/50 bg-rose-600/20 px-4 py-3 text-sm font-semibold text-rose-50 transition hover:border-rose-200 hover:bg-rose-600 hover:text-white">
            <span class="mti-sidebar-nav-icon"><svg viewBox="0 0 24 24">{!! $icons['logout'] !!}</svg></span>
            Logout
        </a>
    </nav>
</aside>
