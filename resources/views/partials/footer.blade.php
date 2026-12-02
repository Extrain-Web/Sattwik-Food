@php
    $ftCategories = \Illuminate\Support\Facades\Cache::remember('footer:categories', now()->addHours(6),
        fn () => \App\Models\Category::active()->topLevel()->orderBy('sort_order')->take(5)->get(['name', 'slug']));
    $ftPhone = $siteSettings['contact_phone'] ?? null;
    $ftWa = $ftPhone ? preg_replace('/\D+/', '', $ftPhone) : null;
    $ftWa = $ftWa && str_starts_with($ftWa, '0') ? '88'.$ftWa : $ftWa;
@endphp

<footer class="ft mt-6 pb-16 md:pb-0">
    {{-- Brand intro + social --}}
    <div class="shell px-4 py-8 sm:py-9">
        <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
            <div>
                <h4 class="ft-h">Sattwik Foods</h4>
                @if (filled($siteSettings['site_description'] ?? null))
                    <p class="ft-meta mt-1.5 max-w-2xl">{{ $siteSettings['site_description'] }}</p>
                @endif
            </div>
            @if ($socialLinks->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2.5">
                    @foreach ($socialLinks as $social)
                        <a href="{{ $social->url }}" target="_blank" rel="noopener" title="{{ $social->label }}" aria-label="{{ $social->label }}" class="ft-soc">
                            <i class="fa-brands fa-{{ $social->icon }} text-[14px]"></i>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Link columns --}}
    <div class="ft-rule">
        <div class="shell px-4 py-9 sm:py-11">
            <div class="grid grid-cols-2 gap-x-6 gap-y-9 sm:grid-cols-3 lg:grid-cols-12 lg:gap-8">
                <div class="col-span-2 sm:col-span-3 lg:col-span-4">
                    <a href="{{ url('/') }}" class="inline-flex select-none items-center" aria-label="Sattwik Foods">
                        @include('partials.brand-logo', ['theme' => 'dark', 'size' => 'lg'])
                    </a>
                    <div class="mt-5 space-y-3">
                        @if (filled($siteSettings['contact_address'] ?? null))
                            <p class="ft-meta flex items-center gap-2.5"><i class="fa-solid fa-location-dot ft-ico w-4"></i>{{ $siteSettings['contact_address'] }}</p>
                        @endif
                        @if (filled($siteSettings['contact_email'] ?? null))
                            <a href="mailto:{{ $siteSettings['contact_email'] }}" class="ft-a flex items-center gap-2.5"><i class="fa-solid fa-envelope ft-ico w-4"></i>{{ $siteSettings['contact_email'] }}</a>
                        @endif
                    </div>
                </div>

                <nav class="lg:col-span-2" aria-label="Shop">
                    <h4 class="ft-h mb-4">Shop</h4>
                    <ul class="space-y-2.5">
                        <li><a href="{{ route('shop') }}" class="ft-a">All Products</a></li>
                        @foreach ($ftCategories as $ftCategory)
                            <li><a href="{{ route('shop', ['category' => $ftCategory->slug]) }}" class="ft-a">{{ $ftCategory->name }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                <nav class="lg:col-span-2" aria-label="Help">
                    <h4 class="ft-h mb-4">Help</h4>
                    <ul class="space-y-2.5">
                        <li><a href="{{ route('track') }}" class="ft-a">Track Order</a></li>
                        <li><a href="{{ route('wholesale') }}" class="ft-a">Wholesale</a></li>
                        <li><a href="{{ route('contact') }}" class="ft-a">Contact Us</a></li>
                        <li><a href="{{ route('about') }}" class="ft-a">About Us</a></li>
                        <li><a href="{{ route('wishlist.index') }}" class="ft-a">Wishlist</a></li>
                        <li><a href="{{ auth()->check() ? route('user.dashboard') : route('login') }}" class="ft-a">{{ auth()->check() ? 'My Account' : 'Sign In / Register' }}</a></li>
                    </ul>
                </nav>

                <nav class="lg:col-span-2" aria-label="Policies">
                    <h4 class="ft-h mb-4">Policies</h4>
                    <ul class="space-y-2.5">
                        @forelse ($footerPages->filter(fn ($p) => filled($p->slug)) as $footerPage)
                            <li><a href="{{ route('pages.show', $footerPage) }}" class="ft-a">{{ $footerPage->title }}</a></li>
                        @empty
                            <li class="ft-meta">Add pages in Admin → Pages</li>
                        @endforelse
                    </ul>
                </nav>

                <div class="col-span-2 sm:col-span-3 lg:col-span-2">
                    <h4 class="ft-h mb-4">Talk to us</h4>
                    <div class="space-y-2.5">
                        @if ($ftPhone)
                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $ftPhone) }}" class="flex items-center gap-2.5 text-[17px] font-bold text-white hover:opacity-90">
                                <i class="fa-solid fa-phone text-[14px] text-[var(--color-primary)]"></i>{{ $ftPhone }}
                            </a>
                            <a href="https://wa.me/{{ $ftWa }}" target="_blank" rel="noopener noreferrer" class="ft-a flex items-center gap-2.5">
                                <i class="fa-brands fa-whatsapp ft-ico text-[14px]"></i>WhatsApp<i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                            </a>
                        @endif
                        {{-- App links (Admin → Settings → Branding) --}}
                        @if (filled($siteSettings['app_store_url'] ?? null))
                            <a href="{{ $siteSettings['app_store_url'] }}" target="_blank" rel="noopener noreferrer" class="ft-a flex items-center gap-2.5">
                                <i class="fa-brands fa-apple ft-ico text-[14px]"></i>App Store
                            </a>
                        @endif
                        @if (filled($siteSettings['google_play_url'] ?? null))
                            <a href="{{ $siteSettings['google_play_url'] }}" target="_blank" rel="noopener noreferrer" class="ft-a flex items-center gap-2.5">
                                <i class="fa-brands fa-google-play ft-ico text-[14px]"></i>Google Play
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Payment methods --}}
    <div class="ft-rule">
        <div class="shell px-4 py-5">
            <div class="flex flex-col items-center gap-3.5 sm:flex-row sm:justify-between">
                <h4 class="ft-h">We Accept</h4>
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <div class="ft-pay w-[62px]" title="VISA"><span class="text-[11px] font-bold tracking-tight" style="color:#A9B6FF">VISA</span></div>
                    <div class="ft-pay w-[62px]" title="Mastercard"><span class="flex items-center"><span class="h-3.5 w-3.5 rounded-full bg-[#EB001B] opacity-85"></span><span class="-ml-2 h-3.5 w-3.5 rounded-full bg-[#F79E1B] opacity-85"></span></span></div>
                    <div class="ft-pay w-[62px]" title="bKash"><span class="text-[10px] font-bold tracking-tight" style="color:#FF6F96">bKash</span></div>
                    <div class="ft-pay w-[62px]" title="Nagad"><span class="text-[10px] font-bold tracking-tight" style="color:#FFB35C">Nagad</span></div>
                    <div class="ft-pay w-[62px]" title="Rocket"><span class="text-[10px] font-bold tracking-tight" style="color:#D090D0">Rocket</span></div>
                    <div class="ft-pay w-[62px]" title="Cash on Delivery"><span class="text-[10px] font-bold tracking-tight" style="color:#7EE2A8">COD</span></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom bar --}}
    <div class="ft-rule">
        <div class="shell px-4 py-4">
            <div class="flex flex-col items-center justify-between gap-2.5 md:flex-row">
                <p class="text-xs text-white/40">&copy; {{ date('Y') }} Sattwik Foods. All rights reserved.</p>
                <span class="text-xs text-white/40">Developed by
                    <a href="https://www.extrainweb.com/" target="_blank" rel="noopener noreferrer" class="font-semibold text-white/65 transition-colors hover:text-[var(--color-primary)]">Extrain Web</a>
                </span>
            </div>
        </div>
    </div>
</footer>
