@props(['title' => 'Admin - Sattwik Foods'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ str_replace('Sattwik Foods', 'Sattwik Foods', $title) }}</title>
    
    <!-- Favicon -->
    @include('partials.favicons')

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Alpine (with the Collapse plugin) comes bundled with @livewireScripts — don't load a second copy. --}}

    <!-- ApexCharts -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    @livewireStyles
    
    <!-- Quill.js -->
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
</head>
<body class="bg-brand-bg font-sans text-brand-navy antialiased" x-data="{ mobileMenuOpen: false }">
        {{-- Mobile Backdrop --}}
        <div x-show="mobileMenuOpen" style="display: none;" x-transition.opacity class="fixed inset-0 bg-gray-900/60 z-40 lg:hidden" @click="mobileMenuOpen = false"></div>

        <aside :class="mobileMenuOpen ? '!flex fixed inset-y-0 left-0 z-50 shadow-2xl' : 'hidden'"
            class="w-64 shrink-0 flex-col bg-brand-navy text-white lg:!flex lg:fixed lg:inset-y-0 lg:left-0 lg:z-50 overflow-y-auto">
            <div class="flex items-center justify-between px-6 py-5 border-b border-white/5">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 font-serif text-xl font-bold">
                    @include('partials.brand-logo', ['theme' => 'dark', 'size' => 'sm'])
                </a>
                <button type="button" @click="mobileMenuOpen = false" class="lg:hidden text-white/60 hover:text-white cursor-pointer" aria-label="Close menu">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <nav x-data="{
                openOrders: {{ request()->routeIs('admin.orders.*', 'admin.abandoned-checkouts.*') ? 'true' : 'false' }},
                openCategories: {{ request()->routeIs('admin.categories.*') ? 'true' : 'false' }},
                openProducts: {{ request()->routeIs('admin.products.*') || request()->routeIs('admin.brands.*') || request()->routeIs('admin.top-selling.*') || request()->routeIs('admin.product-reviews.*') ? 'true' : 'false' }},
                openHomepage: {{ request()->routeIs('admin.banners.*') || request()->routeIs('admin.promo-banners.*') || request()->routeIs('admin.homepage.*') || request()->routeIs('admin.testimonials.*') || request()->routeIs('admin.quick-contact.*') ? 'true' : 'false' }}
            }" class="flex-1 space-y-1 px-3 pb-6">

                <div class="px-3 pt-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-white/40">Management</div>

                @php $sfCanManage = auth()->user()?->isAdmin(); @endphp
                {{-- Dashboard --}}
                <a href="{{ route('admin.dashboard') }}"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                        {{ request()->routeIs('admin.dashboard') ? 'bg-white/10 text-white font-semibold' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                    <i class="fa-solid fa-gauge w-4 text-center"></i>
                    <span>Overview</span>
                </a>

                {{-- Orders Accordion --}}
                <div>
                    <button type="button" @click="openOrders = !openOrders"
                        class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                            {{ request()->routeIs('admin.orders.*', 'admin.abandoned-checkouts.*') ? 'text-white bg-white/5' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-bag-shopping w-4 text-center"></i>
                            <span>Orders</span>
                        </div>
                        <i class="fa-solid fa-chevron-down text-[11px] transition-transform duration-200" :class="openOrders ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="openOrders" x-cloak class="mt-1 space-y-1 pl-9 pr-1">
                        <a href="{{ route('admin.orders.index') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.orders.index') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            All Orders
                        </a>
                        <a href="{{ route('admin.orders.create') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.orders.create') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Create Order
                        </a>
                        @php $incompleteCount = rescue(fn () => \App\Models\AbandonedCheckout::abandoned()->where('status', 'new')->count(), 0, false); @endphp
                        <a href="{{ route('admin.abandoned-checkouts.index') }}"
                            class="flex items-center justify-between rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.abandoned-checkouts.*') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            <span>Incomplete Orders</span>
                            @if ($incompleteCount > 0)
                                <span class="rounded-full bg-brand-orange px-1.5 text-[10px] font-bold text-white">{{ $incompleteCount }}</span>
                            @endif
                        </a>
                    </div>
                </div>

                {{-- Courier (Steadfast): book parcels and follow their delivery status --}}
                <a href="{{ route('admin.courier.index') }}"
                    class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                        {{ request()->routeIs('admin.courier.*') ? 'bg-white/10 text-white font-semibold' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-truck-fast w-4 text-center"></i>
                        <span>Courier (Steadfast)</span>
                    </span>
                </a>

                {{-- Fraud Checker: orders from numbers that didn't take an earlier parcel / blocked numbers --}}
                @php $fraudCount = rescue(fn () => \App\Services\FraudChecker::pendingCount(), 0, false); @endphp
                <a href="{{ route('admin.fraud.index') }}"
                    class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                        {{ request()->routeIs('admin.fraud.*') ? 'bg-white/10 text-white font-semibold' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-user-shield w-4 text-center"></i>
                        <span>Fraud Checker</span>
                    </span>
                    @if ($fraudCount > 0)
                        <span class="rounded-full bg-red-600 px-1.5 text-[10px] font-bold text-white" title="{{ $fraudCount }} order(s) need review">{{ $fraudCount }}</span>
                    @endif
                </a>

                @if ($sfCanManage) {{-- Staff: orders & support only (RestrictStaffRoutes) --}}
                {{-- Categories Accordion --}}
                <div>
                    <button type="button" @click="openCategories = !openCategories"
                        class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                            {{ request()->routeIs('admin.categories.*') ? 'text-white bg-white/5' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-list w-4 text-center"></i>
                            <span>Categories</span>
                        </div>
                        <i class="fa-solid fa-chevron-down text-[11px] transition-transform duration-200" :class="openCategories ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="openCategories" x-cloak class="mt-1 space-y-1 pl-9 pr-1">
                        <a href="{{ route('admin.categories.index') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.categories.index') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            All Categories
                        </a>
                        <a href="{{ route('admin.categories.create') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.categories.create') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Create Category
                        </a>
                    </div>
                </div>

                {{-- Products Accordion --}}
                <div>
                    <button type="button" @click="openProducts = !openProducts"
                        class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                            {{ request()->routeIs('admin.products.*') || request()->routeIs('admin.brands.*') || request()->routeIs('admin.top-selling.*') || request()->routeIs('admin.product-reviews.*') ? 'text-white bg-white/5' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-box w-4 text-center"></i>
                            <span>Products</span>
                        </div>
                        <i class="fa-solid fa-chevron-down text-[11px] transition-transform duration-200" :class="openProducts ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="openProducts" x-cloak class="mt-1 space-y-1 pl-9 pr-1">
                        <a href="{{ route('admin.products.index') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.products.index') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            All Products
                        </a>
                        <a href="{{ route('admin.products.create') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.products.create') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Create Product
                        </a>
                        <a href="{{ route('admin.brands.index') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.brands.*') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Brands
                        </a>
                        <a href="{{ route('admin.top-selling.edit') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.top-selling.*') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Top Selling
                        </a>
                        <a href="{{ route('admin.product-reviews.index') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.product-reviews.*') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Product Reviews
                        </a>
                    </div>
                </div>

                {{-- Homepage Accordion --}}
                <div>
                    <button type="button" @click="openHomepage = !openHomepage"
                        class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                            {{ request()->routeIs('admin.banners.*') || request()->routeIs('admin.promo-banners.*') || request()->routeIs('admin.homepage.*') || request()->routeIs('admin.testimonials.*') || request()->routeIs('admin.quick-contact.*') ? 'text-white bg-white/5' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-table-columns w-4 text-center"></i>
                            <span>Homepage</span>
                        </div>
                        <i class="fa-solid fa-chevron-down text-[11px] transition-transform duration-200" :class="openHomepage ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="openHomepage" x-cloak class="mt-1 space-y-1 pl-9 pr-1">
                        <a href="{{ route('admin.banners.index') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.banners.*') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Hero Banner
                        </a>
                        <a href="{{ route('admin.promo-banners.index') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.promo-banners.*') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Promo Banner
                        </a>
                        <a href="{{ route('admin.homepage.category-sections.index') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.homepage.category-sections.*') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Category Sections
                        </a>
                        <a href="{{ route('admin.testimonials.index') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.testimonials.*') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Customer Reviews
                        </a>
                        <a href="{{ route('admin.quick-contact.edit') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.quick-contact.*') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            Quick Contact Widget
                        </a>
                    </div>
                </div>
                @endif {{-- /Admin-only catalog --}}

                {{-- Customers (Accordion) --}}
                <div x-data="{ open: {{ request()->routeIs('admin.customers.*') || request()->routeIs('admin.staff.*') ? 'true' : 'false' }} }">
                    <button type="button" @click="open = !open"
                        class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                            {{ request()->routeIs('admin.customers.*') || request()->routeIs('admin.staff.*') ? 'bg-white/10 text-white font-semibold' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                        <span class="flex items-center gap-3">
                            <i class="fa-solid fa-users w-4 text-center"></i>
                            <span>Customers</span>
                        </span>
                        <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200" :class="{ 'rotate-180': open }"></i>
                    </button>
                    <div x-show="open" class="mt-1 space-y-1 pl-9 pr-2">
                        <a href="{{ route('admin.customers.index') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.customers.*') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            All Customers
                        </a>
                        @if (auth()->user()?->isSuperAdmin())
                        <a href="{{ route('admin.staff.index') }}"
                            class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                {{ request()->routeIs('admin.staff.*') ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                            All Staff
                        </a>
                        @endif
                    </div>
                </div>

                @if ($sfCanManage) {{-- Staff: orders & support only (RestrictStaffRoutes) --}}
                {{-- Reports --}}
                <a href="{{ route('admin.reports.index') }}"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                        {{ request()->routeIs('admin.reports.*') ? 'bg-white/10 text-white font-semibold' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                    <i class="fa-solid fa-chart-line w-4 text-center"></i>
                    <span>Reports</span>
                </a>

                {{-- Coupons --}}
                <a href="{{ route('admin.coupons.index') }}"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                        {{ request()->routeIs('admin.coupons.*') ? 'bg-white/10 text-white font-semibold' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                    <i class="fa-solid fa-ticket w-4 text-center"></i>
                    <span>Coupons</span>
                </a>

                {{-- Combo offers --}}
                <a href="{{ route('admin.combos.index') }}"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                        {{ request()->routeIs('admin.combos.*') ? 'bg-white/10 text-white font-semibold' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                    <i class="fa-solid fa-gift w-4 text-center"></i>
                    <span>Combo Offers</span>
                </a>
                {{-- Landing pages --}}
                <a href="{{ route('admin.landing-pages.index') }}"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                        {{ request()->routeIs('admin.landing-pages.*') ? 'bg-white/10 text-white font-semibold' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                    <i class="fa-solid fa-bullhorn w-4 text-center"></i>
                    <span>Landing Pages</span>
                </a>
                {{-- FAQ --}}
                <a href="{{ route('admin.faqs.index') }}"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                        {{ request()->routeIs('admin.faqs.*') ? 'bg-white/10 text-white font-semibold' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                    <i class="fa-solid fa-circle-question w-4 text-center"></i>
                    <span>FAQ</span>
                </a>

                {{-- Wholesale (Accordion): requests, orders, catalog --}}
                @php
                    $wholesalePending = \App\Models\WholesaleRequest::where('status', 'pending')->count();
                    $wholesaleNewOrders = \App\Models\WholesaleOrder::where('status', 'pending')->count();
                    $wsActive = request()->routeIs('admin.wholesale.*', 'admin.wholesale-products.*', 'admin.wholesale-sections.*', 'admin.wholesale-orders.*');
                    $wsLinks = [
                        ['admin.wholesale.index', 'admin.wholesale.*', 'Requests', $wholesalePending],
                        ['admin.wholesale-orders.index', 'admin.wholesale-orders.*', 'Orders', $wholesaleNewOrders],
                        ['admin.wholesale-products.index', 'admin.wholesale-products.*', 'Products', 0],
                        ['admin.wholesale-sections.index', 'admin.wholesale-sections.*', 'Sections', 0],
                    ];
                @endphp
                <div x-data="{ open: {{ $wsActive ? 'true' : 'false' }} }">
                    <button type="button" @click="open = !open"
                        class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                            {{ $wsActive ? 'bg-white/10 text-white font-semibold' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                        <span class="flex items-center gap-3">
                            <i class="fa-solid fa-boxes-stacked w-4 text-center"></i>
                            <span>Wholesale</span>
                            @if ($wholesalePending + $wholesaleNewOrders > 0)
                                <span class="rounded-full bg-brand-orange px-2 py-0.5 text-[10px] font-bold text-white">{{ $wholesalePending + $wholesaleNewOrders }}</span>
                            @endif
                        </span>
                        <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200" :class="{ 'rotate-180': open }"></i>
                    </button>
                    <div x-show="open" class="mt-1 space-y-1 pl-9 pr-2">
                        @foreach ($wsLinks as [$wsRoute, $wsPattern, $wsLabel, $wsBadge])
                            <a href="{{ route($wsRoute) }}"
                                class="flex items-center justify-between rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                    {{ request()->routeIs($wsPattern) ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                                <span>{{ $wsLabel }}</span>
                                @if ($wsBadge > 0)
                                    <span class="rounded-full bg-brand-orange px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">{{ $wsBadge }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
                @endif {{-- /Admin-only catalog & marketing --}}

                {{-- Messages --}}
                <a href="{{ route('admin.messages.index') }}"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                        {{ request()->routeIs('admin.messages.*') ? 'bg-white/10 text-white font-semibold' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                    <i class="fa-solid fa-envelope w-4 text-center"></i>
                    <span>Contact Messages</span>
                </a>

                @php
                    $contentRoutes = ['admin.pages.*', 'admin.about.*', 'admin.contact-page.*', 'admin.social-links.*', 'admin.quick-contact.*', 'admin.delivery.*'];
                    $settingsActive = request()->routeIs('admin.settings.*', 'admin.scripts.*', 'admin.pixel.*', 'admin.logs.*', 'admin.steadfast.*', 'admin.telegram.*', 'admin.smtp.*', 'admin.payment-methods.*', ...$contentRoutes);
                @endphp
                @if (auth()->user()?->isSuperAdmin())
                    {{-- Settings hub (super admins): links to every settings & content page --}}
                    <a href="{{ route('admin.settings.index') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                            {{ $settingsActive ? 'bg-emerald-600/30 text-emerald-400 font-bold border border-emerald-500/30' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-solid fa-gear w-4 text-center"></i>
                        <span>Settings</span>
                    </a>
                @elseif ($sfCanManage)
                    {{-- Admins: store content pages they may edit (site-wide settings stay super-admin only) --}}
                    <div x-data="{ open: {{ request()->routeIs(...$contentRoutes) ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open"
                            class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition cursor-pointer
                                {{ request()->routeIs(...$contentRoutes) ? 'text-white bg-white/5' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                            <span class="flex items-center gap-3">
                                <i class="fa-solid fa-file-lines w-4 text-center"></i>
                                <span>Store Content</span>
                            </span>
                            <i class="fa-solid fa-chevron-down text-[11px] transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                        </button>
                        <div x-show="open" x-cloak class="mt-1 space-y-1 pl-9 pr-1">
                            @foreach ([
                                ['admin.pages.index', 'admin.pages.*', 'Pages'],
                                ['admin.about.edit', 'admin.about.*', 'About Page'],
                                ['admin.contact-page.edit', 'admin.contact-page.*', 'Contact Page'],
                                ['admin.social-links.edit', 'admin.social-links.*', 'Social Links'],
                                ['admin.quick-contact.edit', 'admin.quick-contact.*', 'Quick Contact'],
                                ['admin.delivery.edit', 'admin.delivery.*', 'Delivery Charges'],
                            ] as [$routeName, $pattern, $label])
                                <a href="{{ route($routeName) }}"
                                    class="block rounded-lg px-2.5 py-1.5 text-xs transition cursor-pointer
                                        {{ request()->routeIs($pattern) ? 'text-brand-orange font-bold bg-white/5' : 'text-white/60 hover:text-white hover:bg-white/5' }}">
                                    {{ $label }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

            </nav>

            <form action="{{ route('logout') }}" method="POST" class="px-3 pb-6">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-white/60 hover:bg-white/5 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center"></i>
                    Logout
                </button>
            </form>
        </aside>

        <div class="flex-1 flex flex-col min-h-screen lg:ml-64">
            <header class="sticky top-0 z-40 flex items-center justify-between border-b border-gray-200 bg-white/90 backdrop-blur-sm px-6 py-4 shadow-sm">
                <div class="flex items-center gap-3">
                    <button type="button" @click="mobileMenuOpen = true" class="lg:hidden flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-700 hover:text-brand-orange cursor-pointer" aria-label="Open sidebar">
                        <i class="fa-solid fa-bars text-base"></i>
                    </button>
                    <a href="{{ route('admin.dashboard') }}" class="lg:hidden flex items-center">
                        @include('partials.brand-logo', ['size' => 'sm'])
                    </a>
                </div>
                
                <div class="flex items-center gap-4">
                    <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-2 rounded-lg bg-gray-100 px-4 py-2.5 text-sm font-semibold text-brand-navy hover:bg-gray-200 hover:text-brand-orange transition-colors">
                        <i class="fa-solid fa-globe"></i>
                        View Website
                    </a>

                    <form action="{{ route('logout') }}" method="POST" class="lg:hidden">
                        @csrf
                        <button type="submit" class="text-sm font-medium text-gray-500 hover:text-red-500">Logout</button>
                    </form>
                </div>
            </header>

            <main class="p-6 lg:p-10">
                @if (session('status'))
                    <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
                        {{ session('error') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>

        @include('partials.admin-image-shrink')
        @stack('scripts')
        @livewireScripts
</body>
</html>
