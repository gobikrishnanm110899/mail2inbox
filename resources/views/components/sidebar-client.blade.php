@php
    $items = [
        ['label' => 'Dashboard', 'route' => 'client.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Brands', 'route' => 'client.brands', 'icon' => 'brand'],
        ['label' => 'Contacts', 'route' => 'client.contacts', 'icon' => 'contacts'],
        ['label' => 'Email Lists', 'route' => 'client.lists', 'icon' => 'list'],
        ['label' => 'Templates', 'route' => 'client.templates', 'icon' => 'template'],
        ['label' => 'Campaigns', 'route' => 'client.campaigns', 'icon' => 'campaign'],
        ['label' => 'Bounced Emails', 'route' => 'client.bounced-emails', 'icon' => 'blocked'],
        ['label' => 'Subscription', 'route' => 'client.subscription', 'icon' => 'subscription'],
        ['label' => 'Billings', 'route' => 'client.billings', 'icon' => 'billing'],
        ['label' => 'History', 'route' => 'client.history', 'icon' => 'history'],
        ['label' => 'Unsubscribed', 'route' => 'client.unsubscribed', 'icon' => 'blocked'],
        ['label' => 'Settings', 'route' => 'client.settings', 'icon' => 'settings'],
    ];

    $icons = [
        'dashboard' => '<path d="M3 13h8V3H3v10Zm10 8h8V3h-8v18ZM3 21h8v-6H3v6Z"/>',
        'brand' => '<path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/>',
        'contacts' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
        'list' => '<path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/>',
        'template' => '<path d="M4 4h16v16H4z"/><path d="M4 9h16"/><path d="M9 20V9"/>',
        'campaign' => '<path d="m3 11 18-5v12L3 13v-2Z"/><path d="M11.6 16.8A3 3 0 0 1 6 15"/>',
        'subscription' => '<path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-7"/><path d="M2 7h20v5H2z"/><path d="M12 22V7"/><path d="M12 7H7.5a2.5 2.5 0 1 1 2-4L12 7Z"/><path d="M12 7h4.5a2.5 2.5 0 1 0-2-4L12 7Z"/>',
        'billing' => '<path d="M4 7h16v10H4z"/><path d="M4 11h16"/><path d="M8 15h2"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 3v6h6"/><path d="M12 7v5l3 2"/>',
        'blocked' => '<circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/>',
        'mail' => '<path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/>',
        'settings' => '<path d="M12 15.5A3.5 3.5 0 1 0 12 8a3.5 3.5 0 0 0 0 7.5Z"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6v.2a2 2 0 1 1-4 0V21a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1A2 2 0 1 1 4.2 17l.1-.1A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-1.6-1H3a2 2 0 1 1 0-4h.2a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9L4.4 7A2 2 0 1 1 7.2 4.2l.1.1A1.7 1.7 0 0 0 9.2 4a1.7 1.7 0 0 0 1-1.6V2a2 2 0 1 1 4 0v.2a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1A2 2 0 1 1 20 7.2l-.1.1A1.7 1.7 0 0 0 19.6 9c.1.6.7 1 1.4 1h.2a2 2 0 1 1 0 4H21a1.7 1.7 0 0 0-1.6 1Z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    ];
@endphp

<aside class="w-full bg-[radial-gradient(circle_at_top,_rgba(56,189,248,0.2),_transparent_32%),linear-gradient(180deg,_#071a40_0%,_#0f2c73_100%)] text-blue-50 shadow-2xl shadow-blue-950/20 lg:flex lg:h-screen lg:w-72 lg:flex-col lg:overflow-y-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
    <div class="flex items-center justify-between px-6 py-5 lg:block lg:shrink-0">
        <a href="{{ route('client.dashboard') }}" class="mti-sidebar-logo-frame">
            <img src="{{ asset('assets/images/logo-mail2inbox.png') }}" alt="{{ $appName }} logo">
            <p class="text-xs uppercase tracking-[0.28em] text-blue-200">Client Workspace</p>
        </a>
    </div>

    <nav class="space-y-1 px-4 pb-6 lg:flex-1 lg:overflow-y-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
        @foreach ($items as $item)
            <a href="{{ route($item['route']) }}" class="flex items-center gap-3 rounded-[1.3rem] px-4 py-3 text-sm font-medium transition {{ request()->routeIs($item['route']) ? 'bg-white text-blue-900 shadow-xl shadow-blue-950/10' : 'text-blue-100 hover:bg-white/10 hover:text-white' }}">
                <span class="mti-sidebar-nav-icon"><svg viewBox="0 0 24 24">{!! $icons[$item['icon']] !!}</svg></span>
                {{ $item['label'] }}
            </a>
        @endforeach

        <a href="{{ route('logout') }}" data-confirm="Logout from the client panel?" class="mt-6 flex items-center gap-3 rounded-[1.3rem] border border-rose-300/50 bg-rose-600/20 px-4 py-3 text-sm font-semibold text-rose-50 transition hover:border-rose-200 hover:bg-rose-600 hover:text-white">
            <span class="mti-sidebar-nav-icon"><svg viewBox="0 0 24 24">{!! $icons['logout'] !!}</svg></span>
            Logout
        </a>
    </nav>
</aside>
