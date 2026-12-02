<x-layout
    title="আমাদের সম্পর্কে | Sattwik Foods"
    description="Sattwik Foods — বিশ্বস্ত খামারের দুধ থেকে প্রচলিত পদ্ধতিতে তৈরি খাঁটি গাওয়া ঘি। কোনো কৃত্রিম রং বা সংরক্ষক নেই। সারা বাংলাদেশে হোম ডেলিভারি।"
>
    @php
        // Every text comes from Admin → About Page; an empty field falls back to the default.
        $about = fn (string $key, ?string $default = null) => filled($settings[$key] ?? null) ? $settings[$key] : $default;
        $img = fn (?string $path) => filled($path) ? (str_starts_with($path, 'images/') ? asset($path) : image_url($path)) : null;

        $storyImage = $img($settings['about_image'] ?? null) ?: asset('storage/sattwik/ghee-500g.webp');
        $missionImage = $img($settings['about_mission_image'] ?? null);
        $visionImage = $img($settings['about_vision_image'] ?? null);

        $paragraphs = preg_split('/\R{2,}/', trim($about('about_content', 'Sattwik Foods বিশ্বস্ত খামারের দুধ থেকে প্রচলিত পদ্ধতিতে খাঁটি গাওয়া ঘি তৈরি করে সারা বাংলাদেশে পৌঁছে দেয়।')));

        $features = $whyChooseUs->isNotEmpty() ? $whyChooseUs : collect([
            ['icon' => 'fa-solid fa-cow', 'title' => 'বিশ্বস্ত খামারের দুধ', 'description' => 'বাছাই করা খামারের গরুর দুধের মাখন থেকে তৈরি।'],
            ['icon' => 'fa-solid fa-leaf', 'title' => '১০০% প্রাকৃতিক', 'description' => 'কোনো কৃত্রিম রং, ফ্লেভার বা সংরক্ষক নেই।'],
            ['icon' => 'fa-solid fa-shield-halved', 'title' => 'নিরাপদ প্যাকেজিং', 'description' => 'স্বাস্থ্যসম্মত, বায়ুরোধী জারে প্যাক করা।'],
        ]);

        $phone = $settings['contact_phone'] ?? null;
        $orn = '<svg viewBox="0 0 46 16" fill="currentColor" aria-hidden="true"><path d="M0 7h22v2H0z" opacity=".55"/><path d="M20 2l7 6-7 6h4l7-6-7-6zM29 2l7 6-7 6h4l7-6-7-6z"/><circle cx="43" cy="8" r="2.4"/></svg>';
    @endphp

    {{-- ===================== Title band ===================== --}}
    <section class="sf-page-hero">
        <div class="sf-wrap">
            <nav class="sf-crumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">হোম</a><i class="fa-solid fa-angle-right text-[10px]"></i><span>আমাদের সম্পর্কে</span>
            </nav>
            <h1 class="sf-page-title">{{ $about('about_hero_title', 'আমাদের সম্পর্কে') }}</h1>
            @if ($about('about_hero_subtitle'))
                <p class="sf-page-sub">{{ $about('about_hero_subtitle') }}</p>
            @endif
            <span class="sf-gold-line"></span>
        </div>
    </section>

    {{-- ===================== Story ===================== --}}
    <section class="sf-sec">
        <div class="sf-wrap sf-story">
            <div class="sf-story-pic">
                <img src="{{ $storyImage }}" alt="Sattwik Foods গাওয়া ঘি" loading="eager" decoding="async">
                <span class="sf-story-badge"><span><b>১০০%</b>খাঁটি ও<br>প্রাকৃতিক</span></span>
            </div>

            <div>
                <span class="sf-eyebrow"><i class="fa-solid fa-leaf text-[12px]"></i>স্বাদে ও ঘ্রাণে অতুলনীয়</span>
                <h2 class="sf-h2 mt-3">{{ $about('about_title', 'আমাদের গল্প') }}</h2>
                <div class="sf-prose mt-4">
                    @foreach ($paragraphs as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('shop') }}" class="sf-btn sf-btn-primary !w-auto !px-6 !py-3 !text-base"><i class="fa-solid fa-bag-shopping"></i>প্রোডাক্ট দেখুন</a>
                    <a href="{{ route('contact') }}" class="sf-btn sf-btn-ghost !w-auto !px-6 !py-3 !text-base"><i class="fa-solid fa-phone"></i>যোগাযোগ করুন</a>
                </div>
            </div>
        </div>
    </section>

    {{-- ===================== Counters ===================== --}}
    @if ($counters->isNotEmpty())
        <section class="sf-sec !pt-0">
            <div class="sf-wrap">
                <h2 class="sf-title">
                    <span class="sf-title-orn">{!! $orn !!}</span>
                    <span>{{ $about('about_counters_title', 'এক নজরে') }}</span>
                    <span class="sf-title-orn is-right">{!! $orn !!}</span>
                </h2>
                <div class="sf-stats">
                    @foreach ($counters->take(4) as $counter)
                        <div class="sf-stat">
                            <p class="sf-stat-num">{{ $counter['value'] }}{{ $counter['suffix'] ?? '' }}</p>
                            <p class="sf-stat-label">{{ $counter['label'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== Mission & vision ===================== --}}
    @if ($about('about_mission_content') || $about('about_vision_content'))
        <section class="sf-sec !pt-0">
            <div class="sf-wrap sf-mv">
                @foreach ([
                    ['title' => $about('about_mission_title', 'আমাদের মিশন'), 'text' => $about('about_mission_content'), 'icon' => 'fa-solid fa-bullseye', 'image' => $missionImage],
                    ['title' => $about('about_vision_title', 'আমাদের ভিশন'), 'text' => $about('about_vision_content'), 'icon' => 'fa-solid fa-eye', 'image' => $visionImage],
                ] as $block)
                    @if ($block['text'])
                        <article class="sf-card sf-mv-card">
                            @if ($block['image'])
                                <img src="{{ $block['image'] }}" alt="{{ $block['title'] }}" class="sf-mv-pic" loading="lazy">
                            @else
                                <span class="sf-mv-ico"><i class="{{ $block['icon'] }}"></i></span>
                            @endif
                            <h3 class="sf-h2 !text-[24px]">{{ $block['title'] }}</h3>
                            <div class="sf-prose mt-3">
                                @foreach (preg_split('/\R{2,}/', trim($block['text'])) as $paragraph)
                                    <p>{{ $paragraph }}</p>
                                @endforeach
                            </div>
                        </article>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===================== Why us ===================== --}}
    <section class="sf-sec !pt-0">
        <div class="sf-wrap">
            <h2 class="sf-title">
                <span class="sf-title-orn">{!! $orn !!}</span>
                <span>{{ $about('about_why_choose_us_title', 'কেন আমাদের বেছে নেবেন?') }}</span>
                <span class="sf-title-orn is-right">{!! $orn !!}</span>
            </h2>
            <div class="sf-feat">
                @foreach ($features as $feature)
                    <div class="sf-feat-card">
                        <span class="sf-why-ico"><i class="{{ $feature['icon'] ?? 'fa-solid fa-circle-check' }}"></i></span>
                        <div>
                            <p class="sf-feat-title">{{ $feature['title'] }}</p>
                            @if (filled($feature['description'] ?? null))
                                <p class="sf-feat-text">{{ $feature['description'] }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===================== Call to action ===================== --}}
    <section class="sf-sec !pt-0">
        <div class="sf-wrap">
            <div class="sf-cta">
                <div>
                    <p class="sf-cta-title">খাঁটি গাওয়া ঘি-এর স্বাদ নিন আজই</p>
                    <p class="mt-1 text-[16px] text-[#fbe9cf]">সারা বাংলাদেশে হোম ডেলিভারি · ক্যাশ অন ডেলিভারি</p>
                </div>
                <div class="sf-cta-actions">
                    <a href="{{ route('home') }}#products" class="sf-btn sf-btn-gold"><i class="fa-solid fa-cart-shopping"></i>এখনই অর্ডার করুন</a>
                    @if ($phone)
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="sf-btn sf-btn-outline-light"><i class="fa-solid fa-phone"></i>{{ $phone }}</a>
                    @endif
                </div>
            </div>
        </div>
    </section>
</x-layout>
