@php
    $navItems = [
        ['label' => 'Home', 'route' => 'home'],
        ['label' => 'About Us', 'route' => 'about'],
        ['label' => 'How It Works', 'route' => 'how-it-works'],
        ['label' => 'Features', 'route' => 'features'],
        ['label' => 'Pricing', 'route' => 'pricing'],
        ['label' => 'Contact', 'route' => 'contact'],
    ];
@endphp

<nav class="mti-navbar">
    <div class="mti-container mti-nav-inner">
        <a class="mti-logo mti-logo-with-image" href="{{ route('home') }}">
            <img src="{{ asset('assets/images/logo-mail2inbox.png') }}" alt="{{ $appName ?? 'Mailto Inbox' }} logo">
        </a>

        <div class="mti-nav-links">
            @foreach ($navItems as $item)
                <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['route'])) aria-current="page" @endif>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>

        <div class="mti-nav-actions">
            <a class="mti-button mti-button-outline" href="{{ route('client.login') }}">Login</a>
            <a class="mti-button mti-button-primary" href="{{ route('enquiry') }}">Enquire Now</a>
        </div>

        <details class="mti-mobile-menu">
            <summary aria-label="Open menu">
                <span></span>
                <span></span>
                <span></span>
            </summary>
            <div class="mti-mobile-menu-panel">
                @foreach ($navItems as $item)
                    <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['route'])) aria-current="page" @endif>
                        {{ $item['label'] }}
                    </a>
                @endforeach
                <div class="mti-mobile-menu-actions">
                    <a class="mti-button mti-button-outline" href="{{ route('client.login') }}">Login</a>
                    <a class="mti-button mti-button-primary" href="{{ route('enquiry') }}">Enquire Now</a>
                </div>
            </div>
        </details>
    </div>
</nav>
