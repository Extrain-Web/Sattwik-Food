@php
    $sfPhone = $siteSettings['contact_phone'] ?? null;
    $sfWaRaw = ($siteSettings['quick_whatsapp_number'] ?? null) ?: $sfPhone;
    $sfWa = $sfWaRaw ? preg_replace('/\D+/', '', $sfWaRaw) : null;
    $sfWa = $sfWa && str_starts_with($sfWa, '0') ? '88'.$sfWa : $sfWa;
    $sfEmail = $siteSettings['contact_email'] ?? null;
@endphp

{{-- Service strip: home delivery · cash on delivery · customer care --}}
<section class="sf-service">
    <div class="sf-wrap sf-service-grid">
        <div class="sf-service-item">
            <i class="fa-solid fa-truck-fast sf-service-ico"></i>
            <div>
                <p class="sf-service-title">হোম ডেলিভারি</p>
                <p class="sf-service-sub">সারা বাংলাদেশে</p>
            </div>
        </div>
        <div class="sf-service-item">
            <i class="fa-solid fa-hand-holding-dollar sf-service-ico"></i>
            <div>
                <p class="sf-service-title">ক্যাশ অন ডেলিভারি</p>
                <p class="sf-service-sub">পণ্য হাতে পেয়ে মূল্য পরিশোধ</p>
            </div>
        </div>
        <div class="sf-service-item">
            <i class="fa-solid fa-headset sf-service-ico"></i>
            <div>
                <p class="sf-service-title">গ্রাহক সেবা</p>
                @if ($sfPhone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $sfPhone) }}" class="sf-service-sub block font-semibold !text-[var(--sf-ink)]">{{ $sfPhone }}</a>
                @endif
                <p class="sf-service-sub">(সকাল ৯টা – রাত ১০টা)</p>
            </div>
        </div>
    </div>
</section>

<footer class="sf-ft">
    <div class="sf-wrap sf-ft-grid">
        <div class="sf-ft-col sf-ft-brand">
            <a href="{{ route('home') }}" aria-label="Sattwik Foods — হোম">
                <img src="{{ asset('images/sattwik/sattwik-logo.png') }}" alt="Sattwik Foods" width="640" height="426" loading="lazy">
            </a>
            <div>
                <p class="sf-ft-name">Sattwik Foods</p>
                <p class="mt-1 text-[16px]">স্বাদে ও ঘ্রাণে অতুলনীয়</p>
            </div>
        </div>

        <div class="sf-ft-col">
            <p class="sf-ft-h">গুরুত্বপূর্ণ লিংক</p>
            <nav class="sf-ft-links grid grid-cols-2 gap-x-6">
                <a href="{{ route('home') }}"><i class="fa-solid fa-angle-right text-[11px]"></i>হোম</a>
                @foreach (\Illuminate\Support\Facades\Cache::remember('nav:landing_pages', now()->addHours(6), fn () => \App\Models\LandingPage::inMenu()->get(['id', 'name', 'slug'])) as $lp)
                    <a href="{{ route('landing.show', $lp->slug) }}"><i class="fa-solid fa-angle-right text-[11px]"></i>{{ $lp->name }}</a>
                @endforeach
                <a href="{{ route('shop') }}"><i class="fa-solid fa-angle-right text-[11px]"></i>সমস্ত প্রোডাক্ট</a>
                <a href="{{ route('about') }}"><i class="fa-solid fa-angle-right text-[11px]"></i>আমাদের সম্পর্কে</a>
                <a href="{{ route('contact') }}"><i class="fa-solid fa-angle-right text-[11px]"></i>যোগাযোগ</a>
                <a href="{{ route('track') }}"><i class="fa-solid fa-angle-right text-[11px]"></i>অর্ডার ট্র্যাক</a>
                <a href="{{ route('faq') }}"><i class="fa-solid fa-angle-right text-[11px]"></i>সাধারণ জিজ্ঞাসা</a>
            </nav>
        </div>

        <div class="sf-ft-col">
            <p class="sf-ft-h">যোগাযোগ করুন</p>
            <div class="space-y-1.5 text-[15px]">
                @if ($sfPhone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $sfPhone) }}" class="flex items-center gap-2 hover:text-white"><i class="fa-solid fa-phone text-[13px] text-[var(--sf-gold-soft)]"></i>{{ $sfPhone }}</a>
                @endif
                @if ($sfEmail)
                    <a href="mailto:{{ $sfEmail }}" class="flex items-center gap-2 hover:text-white"><i class="fa-solid fa-envelope text-[13px] text-[var(--sf-gold-soft)]"></i>{{ $sfEmail }}</a>
                @endif
            </div>
            <div class="mt-4 flex items-center gap-3">
                @if ($sfWa)
                    <a href="https://wa.me/{{ $sfWa }}" target="_blank" rel="noopener" class="sf-ft-soc text-[#25d366]" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                @endif
                @foreach ($socialLinks as $social)
                    <a href="{{ $social->url }}" target="_blank" rel="noopener" class="sf-ft-soc text-[var(--sf-red)]" aria-label="{{ $social->label }}"><i class="fa-brands fa-{{ $social->icon }}"></i></a>
                @endforeach
            </div>
        </div>
    </div>
    <div class="sf-ft-bottom">
        <div class="sf-wrap flex flex-col items-center justify-between gap-2 md:flex-row">
            <span>© {{ now()->year }} Sattwik Foods — সর্বস্বত্ব সংরক্ষিত</span>
            @if (($footerPages ?? collect())->isNotEmpty())
                <nav class="flex flex-wrap justify-center gap-x-4 gap-y-1">
                    @foreach ($footerPages->take(4) as $page)
                        <a href="{{ route('pages.show', $page->slug) }}" class="hover:text-white">{{ $page->title }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
    </div>
</footer>

{{-- Mobile: sticky order button (not on cart / checkout, where the page has its own) --}}
@unless (request()->routeIs('cart.*', 'checkout.*'))
    <div class="sf-mbar md:hidden">
        <a href="{{ request()->routeIs('landing.*') ? '#order' : (request()->routeIs('home') ? '#products' : route('home').'#products') }}">
            <i class="fa-solid fa-cart-shopping"></i>এখনই অর্ডার করুন
        </a>
    </div>
@endunless
