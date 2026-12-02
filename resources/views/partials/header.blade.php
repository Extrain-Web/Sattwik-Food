@php
    $hs = \App\Models\SiteSetting::getAll();
    $hdPhone = $hs['contact_phone'] ?? null;
    $hdEmail = $hs['contact_email'] ?? null;
    $currentCategory = request('category');

    // Policy links in the top bar — only active pages that exist (Admin → Pages).
    // The cache is cleared whenever a page is saved or deleted (Page::booted).
    $hdPages = \Illuminate\Support\Facades\Cache::remember('nav:policy_pages', now()->addHours(6), fn () => \App\Models\Page::active()
        ->whereIn('slug', ['terms-conditions', 'privacy-policy', 'return-refund-policy'])
        ->pluck('title', 'slug'));
    $hdPageLabels = ['terms-conditions' => 'Terms & Conditions', 'privacy-policy' => 'Privacy Policy', 'return-refund-policy' => 'Refund Policy'];
@endphp

{{-- ============ Top bar (desktop) ============ --}}
<div class="kd-top hidden md:block">
    <div class="shell flex h-9 items-center justify-between gap-6">
        <div class="flex min-w-0 items-center gap-6">
            @if ($hdPhone)
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $hdPhone) }}" class="kd-top-link"><x-icon name="phone" size="13" />{{ $hdPhone }}</a>
            @endif
            @if ($hdEmail)
                <a href="mailto:{{ $hdEmail }}" class="kd-top-link truncate"><i class="fa-regular fa-envelope text-[12px]"></i>{{ $hdEmail }}</a>
            @endif
        </div>
        <nav class="flex shrink-0 items-center">
            <a href="{{ route('wholesale.apply') }}" wire:navigate class="kd-top-link kd-top-hl"><i class="fa-solid fa-store text-[11px]"></i>Become a Wholesaler</a>
            @foreach ($hdPageLabels as $slug => $label)
                @if ($hdPages->has($slug))
                    <span class="kd-top-dot" aria-hidden="true"></span>
                    <a href="{{ route('pages.show', $slug) }}" wire:navigate class="kd-top-link">{{ $label }}</a>
                @endif
            @endforeach
            <span class="kd-top-dot" aria-hidden="true"></span>
            <a href="{{ route('track') }}" wire:navigate class="kd-top-link">Track Order</a>
        </nav>
    </div>
</div>

<header class="kd-header sticky top-0 z-[60] w-full bg-white">
    {{-- ============ Main row ============ --}}
    <div class="shell">
        {{-- Desktop / tablet: logo · search · icons --}}
        <div class="kd-row hidden md:grid">
            <a href="{{ url('/') }}" wire:navigate class="shrink-0" aria-label="{{ config('app.name') }} home">
                @include('partials.brand-logo', ['theme' => 'light', 'size' => 'md'])
            </a>

            <div class="relative w-full min-w-0 max-w-[780px] justify-self-center">
                <livewire:global-search />
            </div>

            <div class="flex items-center gap-1">
                <a href="{{ route('shop') }}" wire:navigate class="kd-ico">
                    <i class="fa-solid fa-table-cells-large text-[18px]"></i><span>All Products</span>
                </a>

                @auth
                    <div class="relative" x-data="{ o: false }" @mouseenter="o = true" @mouseleave="o = false">
                        <a href="{{ route('user.dashboard') }}" wire:navigate class="kd-ico">
                            <x-icon name="user" size="20" /><span class="max-w-[72px] truncate">{{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</span>
                        </a>
                        <div x-show="o" x-cloak x-transition.opacity.duration.150ms class="absolute right-0 top-full z-[90] w-52 pt-2">
                            <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-xl">
                                <div class="border-b border-gray-100 px-4 py-3">
                                    <p class="truncate text-sm font-semibold text-gray-800">{{ auth()->user()->name }}</p>
                                    <p class="truncate text-xs text-gray-500">{{ auth()->user()->email }}</p>
                                </div>
                                <a href="{{ route('user.dashboard') }}" wire:navigate class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50">My Account</a>
                                @if (auth()->user()->is_admin)
                                    <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50">Admin Panel</a>
                                @endif
                                <form action="{{ route('logout') }}" method="POST" class="border-t border-gray-100">
                                    @csrf
                                    <button type="submit" class="w-full cursor-pointer px-4 py-2.5 text-left text-sm text-red-600 hover:bg-gray-50">Logout</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" wire:navigate class="kd-ico">
                        <x-icon name="user" size="20" /><span>Sign in</span>
                    </a>
                @endauth

                <a href="{{ route('wishlist.index') }}" wire:navigate class="kd-ico">
                    <x-icon name="heart" size="20" /><span>Wishlist</span>
                    <span data-wishlist-count class="kd-badge {{ $wishlistCount > 0 ? '' : 'hidden' }}">{{ $wishlistCount }}</span>
                </a>
                <button type="button" data-cart-open class="kd-ico cursor-pointer">
                    <x-icon name="cart" size="20" /><span>Cart</span>
                    <span data-cart-count class="kd-badge {{ $cartCount > 0 ? '' : 'hidden' }}">{{ $cartCount }}</span>
                </button>
            </div>
        </div>

        {{-- Mobile: menu · logo · wishlist · cart, then search --}}
        <div class="md:hidden">
            <div class="flex h-14 items-center gap-1">
                <button type="button" data-drawer-open="mobile-menu-drawer" aria-label="Menu" class="kd-ico-sm -ml-2 cursor-pointer"><x-icon name="menu" size="22" /></button>
                <a href="{{ url('/') }}" wire:navigate class="min-w-0 flex-1">@include('partials.brand-logo', ['theme' => 'light', 'size' => 'sm'])</a>
                <a href="{{ route('wishlist.index') }}" wire:navigate aria-label="Wishlist" class="kd-ico-sm relative">
                    <x-icon name="heart" size="21" />
                    <span data-wishlist-count class="kd-badge !right-0 !top-0 {{ $wishlistCount > 0 ? '' : 'hidden' }}">{{ $wishlistCount }}</span>
                </a>
                <button type="button" data-cart-open aria-label="Cart" class="kd-ico-sm relative -mr-2 cursor-pointer">
                    <x-icon name="cart" size="21" />
                    <span data-cart-count class="kd-badge !right-0 !top-0 {{ $cartCount > 0 ? '' : 'hidden' }}">{{ $cartCount }}</span>
                </button>
            </div>
            <form action="{{ route('shop') }}" method="GET" class="pb-3">
                <div class="kd-search">
                    <span class="flex shrink-0 items-center pl-3 text-gray-400"><x-icon name="search" size="17" /></span>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search products, brands…" aria-label="Search" autocomplete="off"
                        class="h-full min-w-0 flex-1 bg-transparent px-2.5 text-sm text-gray-800 placeholder-gray-400 focus:outline-none">
                    <button type="submit" class="kd-search-btn !px-4" aria-label="Search"><x-icon name="search" size="16" /></button>
                </div>
            </form>
        </div>
    </div>

    {{-- ============ Orange category bar ============ --}}
    <nav class="kd-cats" aria-label="Categories">
        <div class="shell flex h-11 items-center gap-2">
            <button type="button" data-drawer-open="category-drawer" class="kd-all cursor-pointer">
                <i class="fa-solid fa-bars text-[13px]"></i>All
            </button>
            <div class="kd-cats-track min-w-0 flex-1">
                @foreach ($navCategories as $navCategory)
                    @php
                        $navSubs = $navCategory['subcategories'] ?? [];
                        $navActive = $currentCategory === $navCategory['slug'] || collect($navSubs)->contains('slug', $currentCategory);
                    @endphp
                    @if ($navSubs === [])
                        <a href="{{ route('shop', ['category' => $navCategory['slug']]) }}" wire:navigate
                            class="kd-cat {{ $navActive ? 'is-active' : '' }}">
                            @if (! empty($navCategory['image']))
                                <img src="{{ image_url($navCategory['image']) }}" alt="" loading="lazy" decoding="async">
                            @endif
                            {{ $navCategory['name'] }}
                        </a>
                    @else
                        {{-- Major category with a sub-category dropdown (desktop: hover / chevron click; mobile: plain link, tree lives in the "All" drawer) --}}
                        <div class="kd-catdd-wrap" x-data="{ open: false, at: 0 }" @mouseenter="if (window.innerWidth >= 1024) { open = true; at = Date.now() }" @mouseleave="open = false"
                            @keydown.escape="open = false" @click.outside="open = false">
                            <a href="{{ route('shop', ['category' => $navCategory['slug']]) }}" wire:navigate
                                class="kd-cat {{ $navActive ? 'is-active' : '' }}" @click="open = false">
                                @if (! empty($navCategory['image']))
                                    <img src="{{ image_url($navCategory['image']) }}" alt="" loading="lazy" decoding="async" class="kd-cat-photo">
                                @endif
                                {{ $navCategory['name'] }}
                            </a>
                            <button type="button" class="kd-catdd-toggle hidden lg:inline-grid" @click="if (Date.now() - at > 400) open = !open" :aria-expanded="open.toString()"
                                aria-label="Show {{ $navCategory['name'] }} categories">
                                <span class="inline-grid transition-transform duration-200" :class="open && 'rotate-180'"><i class="fa-solid fa-chevron-down text-[10px]"></i></span>
                            </button>
                            <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="kd-catdd hidden lg:block" role="menu">
                                <div class="kd-catdd-panel">
                                    <a href="{{ route('shop', ['category' => $navCategory['slug']]) }}" wire:navigate class="kd-catdd-hero" @click="open = false">
                                        <img src="{{ image_url($navCategory['image'] ?? null, urlencode($navCategory['name'])) }}" alt="{{ $navCategory['name'] }}" loading="lazy" decoding="async">
                                        <span>Shop all {{ $navCategory['name'] }} <i class="fa-solid fa-arrow-right-long text-[11px]"></i></span>
                                    </a>
                                    <ul class="kd-catdd-list">
                                        @foreach ($navSubs as $navSub)
                                            <li>
                                                <a href="{{ route('shop', ['category' => $navSub['slug']]) }}" wire:navigate role="menuitem" @click="open = false"
                                                    class="{{ $currentCategory === $navSub['slug'] ? 'is-active' : '' }}">
                                                    {{ $navSub['name'] }}<i class="fa-solid fa-chevron-right text-[9px]"></i>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
            <a href="{{ route('offers') }}" wire:navigate class="kd-sell"><i class="fa-solid fa-fire text-[12px]"></i>Offers</a>
        </div>
    </nav>
</header>
