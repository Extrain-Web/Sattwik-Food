@php
    $sfPhone = \App\Models\SiteSetting::get('contact_phone');
    // Landing pages marked "show in menu" (Admin → Landing Pages) sit after হোম.
    $sfLanding = \Illuminate\Support\Facades\Cache::remember('nav:landing_pages', now()->addHours(6),
        fn () => \App\Models\LandingPage::inMenu()->get(['id', 'name', 'slug']));
    $sfCurrentLanding = request()->route('landingPage');
    $sfNav = [
        ['label' => 'হোম', 'url' => route('home'), 'active' => request()->routeIs('home'), 'icon' => 'fa-solid fa-house'],
        ...$sfLanding->map(fn ($lp) => [
            'label' => $lp->name,
            'url' => route('landing.show', $lp->slug),
            'active' => request()->routeIs('landing.*') && optional($sfCurrentLanding)->slug === $lp->slug,
            'icon' => 'fa-solid fa-jar',
        ])->all(),
        ['label' => 'সমস্ত প্রোডাক্ট', 'url' => route('shop'), 'active' => request()->routeIs('shop', 'products.show'), 'icon' => 'fa-solid fa-store'],
        ['label' => 'আমাদের সম্পর্কে', 'url' => route('about'), 'active' => request()->routeIs('about'), 'icon' => 'fa-solid fa-leaf'],
        ['label' => 'যোগাযোগ', 'url' => route('contact'), 'active' => request()->routeIs('contact'), 'icon' => 'fa-solid fa-phone'],
    ];
@endphp

@php
    $tbEmail = \App\Models\SiteSetting::get('contact_email');
    $tbAddress = \App\Models\SiteSetting::get('contact_address');
    $tbHours = \App\Models\SiteSetting::get('contact_hours');
    $tbWaRaw = \App\Models\SiteSetting::get('quick_whatsapp_number') ?: $sfPhone;
    $tbWa = $tbWaRaw ? preg_replace('/\D+/', '', $tbWaRaw) : null;
    $tbWa = $tbWa && str_starts_with($tbWa, '0') ? '88'.$tbWa : $tbWa;
@endphp

{{-- ============ Red contact bar (scrolls away; the header below stays sticky) ============ --}}
<div class="sf-topbar">
    <div class="sf-wrap sf-topbar-row">
        <div class="sf-topbar-group">
            @if ($sfPhone)
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $sfPhone) }}" class="sf-topbar-item"><i class="fa-solid fa-phone-volume"></i><span><span class="hidden sm:inline">অর্ডার: </span>{{ $sfPhone }}</span></a>
            @endif
            @if ($tbWa)
                <a href="https://wa.me/{{ $tbWa }}" target="_blank" rel="noopener" class="sf-topbar-item hidden md:inline-flex"><i class="fa-brands fa-whatsapp text-[15px]"></i>WhatsApp</a>
            @endif
            @if ($tbEmail)
                <a href="mailto:{{ $tbEmail }}" class="sf-topbar-item hidden lg:inline-flex"><i class="fa-solid fa-envelope"></i>{{ $tbEmail }}</a>
            @endif
        </div>
        <div class="sf-topbar-group justify-end">
            @if ($tbHours)
                <span class="sf-topbar-item hidden lg:inline-flex"><i class="fa-regular fa-clock"></i>{{ $tbHours }}</span>
            @endif
            <a href="{{ route('contact') }}" class="sf-topbar-item min-w-0">
                <i class="fa-solid fa-location-dot"></i>
                <span class="truncate">{{ $tbAddress ?: 'সারা বাংলাদেশে হোম ডেলিভারি' }}</span>
            </a>
        </div>
    </div>
</div>

<header class="sf-hd" x-data="{ menu: false }" @keydown.escape.window="menu = false">
    <div class="sf-wrap">
        <div class="sf-hd-row">
            {{-- Mobile: menu button --}}
            <button type="button" class="sf-icon-btn md:hidden -ml-2" @click="menu = true" aria-label="মেনু খুলুন">
                <i class="fa-solid fa-bars text-[24px]"></i>
            </button>

            <a href="{{ route('home') }}" class="sf-logo" aria-label="Sattwik Foods — হোম">
                <img src="{{ asset('images/sattwik/sattwik-logo.png') }}" alt="Sattwik Foods" width="640" height="426">
            </a>

            {{-- Desktop navigation --}}
            <nav class="sf-nav hidden md:flex" aria-label="প্রধান মেনু">
                @foreach ($sfNav as $item)
                    <a href="{{ $item['url'] }}" class="{{ $item['active'] ? 'is-active' : '' }}" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>

            {{-- Desktop: order / cart button --}}
            <button type="button" data-cart-open class="sf-order-btn hidden md:inline-flex">
                <i class="fa-solid fa-cart-shopping text-[18px]"></i>
                অর্ডার করুন
                <span data-cart-count class="sf-count {{ $cartCount > 0 ? '' : 'hidden' }}">{{ $cartCount }}</span>
            </button>

            {{-- Mobile: cart icon --}}
            <button type="button" data-cart-open class="sf-icon-btn md:hidden -mr-2" aria-label="কার্ট">
                <i class="fa-solid fa-cart-shopping text-[24px]"></i>
                <span data-cart-count class="sf-count {{ $cartCount > 0 ? '' : 'hidden' }}">{{ $cartCount }}</span>
            </button>
        </div>
    </div>

    {{-- Mobile slide-in menu --}}
    <div x-show="menu" x-cloak class="fixed inset-0 z-[90] md:hidden" role="dialog" aria-modal="true" aria-label="মেনু">
        <div x-show="menu" x-transition.opacity class="absolute inset-0 bg-black/45" @click="menu = false"></div>
        <div x-show="menu"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
            class="sf-menu-panel absolute inset-y-0 left-0 flex w-[82%] max-w-[320px] flex-col overflow-y-auto">
            <div class="flex items-center justify-between px-5 py-4">
                <img src="{{ asset('images/sattwik/sattwik-logo.png') }}" alt="Sattwik Foods" class="h-12 w-auto">
                <button type="button" class="sf-icon-btn -mr-2" @click="menu = false" aria-label="মেনু বন্ধ করুন"><i class="fa-solid fa-xmark text-[24px]"></i></button>
            </div>
            <nav class="border-t border-[#f0dcb8]">
                @foreach ($sfNav as $item)
                    <a href="{{ $item['url'] }}" class="{{ $item['active'] ? 'is-active' : '' }}"><i class="{{ $item['icon'] }}"></i>{{ $item['label'] }}</a>
                @endforeach
                <a href="{{ route('track') }}"><i class="fa-solid fa-truck-fast"></i>অর্ডার ট্র্যাক করুন</a>
                @auth
                    <a href="{{ auth()->user()->is_admin ? route('admin.dashboard') : route('user.dashboard') }}"><i class="fa-solid fa-user"></i>আমার অ্যাকাউন্ট</a>
                @else
                    <a href="{{ route('login') }}"><i class="fa-solid fa-user"></i>লগইন</a>
                @endauth
            </nav>
            @if (filled($sfPhone))
                <div class="mt-auto px-5 py-5 text-sm text-[var(--sf-ink-soft)]">
                    অর্ডার ও তথ্যের জন্য কল করুন
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $sfPhone) }}" class="!border-0 !px-0 !py-1 text-lg !text-[var(--sf-red)]">{{ $sfPhone }}</a>
                </div>
            @endif
        </div>
    </div>
</header>
