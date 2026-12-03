@props([
    'title' => 'Sattwik Foods — খাঁটি গাওয়া ঘি | স্বাদে ও ঘ্রাণে অতুলনীয়',
    'description' => null,
    'image' => null,
    'type' => 'website',
    'product' => null,
])
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        // Pages pass "Name - Sattwik Foods" style titles; show the shop's real name instead.
        $title = str_replace('Sattwik Foods', 'Sattwik Foods', (string) $title);
        $title = preg_replace('/^(.*\bSattwik Foods\b.*?)\s+[-|]\s+Sattwik Foods$/u', '$1', $title);
    @endphp
    <title>{{ $title }}</title>

    {{-- SEO + social sharing --}}
    @php
        $metaDescription = $description
            ?: (\App\Models\SiteSetting::get('site_description')
                ?: 'Sattwik Foods — বিশ্বস্ত খামারের দুধ থেকে তৈরি খাঁটি গাওয়া ঘি। সারা বাংলাদেশে হোম ডেলিভারি।');
        $metaImage = $image ? image_url($image) : asset('images/sattwik/sattwik-logo.png');
        
        $orgSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'OnlineStore',
            'name' => 'Sattwik Foods',
            'alternateName' => 'সাত্ত্বিক ফুডস',
            'url' => url('/'),
            'logo' => asset('images/sattwik/sattwik-logo.png'),
            'slogan' => 'স্বাদে ও ঘ্রাণে অতুলনীয়',
            'description' => 'Sattwik Foods — বিশ্বস্ত খামারের দুধ থেকে তৈরি খাঁটি গাওয়া ঘি।',
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'telephone' => \App\Models\SiteSetting::get('contact_phone', ''),
                'contactType' => 'customer service',
                'areaServed' => 'BD',
                'availableLanguage' => ['Bengali', 'English']
            ]
        ];

        $socialLinks = array_values(array_filter([
            \App\Models\SiteSetting::get('facebook_url'),
            \App\Models\SiteSetting::get('instagram_url'),
            \App\Models\SiteSetting::get('twitter_url'),
        ]));
        if (!empty($socialLinks)) {
            $orgSchema['sameAs'] = $socialLinks;
        }

        $websiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'Sattwik Foods',
            'alternateName' => 'সাত্ত্বিক ফুডস',
            'url' => url('/'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('shop') . '?search={search_term_string}',
                'query-input' => 'required name=search_term_string'
            ]
        ];
    @endphp

    <script type="application/ld+json">
        {!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
    <script type="application/ld+json">
        {!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDescription), 160) }}">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:type" content="{{ $type ?? 'website' }}">
    @if(($type ?? 'website') === 'product' && $product)
        <meta property="product:price:amount" content="{{ $product->price }}">
        <meta property="product:price:currency" content="BDT">
        <meta property="product:availability" content="{{ $product->stock > 0 ? 'in stock' : 'out of stock' }}">
    @endif
    <meta property="og:site_name" content="Sattwik Foods">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDescription), 200) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $metaImage }}">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDescription), 200) }}">
    <meta name="twitter:image" content="{{ $metaImage }}">

    {{-- Data layer initialization & page events --}}
    <script>window.dataLayer = window.dataLayer || [];</script>
    @stack('datalayer')

    <!-- Favicon -->
    @include('partials.favicons')
    
    <!-- Google Fonts: Hind Siliguri for Bengali -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Josefin+Sans:wght@700;900&family=Syne:wght@600&family=Rubik:wght@400&family=Hind+Siliguri:wght@300;400;500;600;700&family=Noto+Serif+Bengali:wght@600;700;800&family=Marcellus&family=Amiri:wght@400;700&family=Cormorant+Garamond:ital,wght@1,400;1,500;1,600&display=swap" rel="stylesheet">
    
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    {{-- Meta Pixel & Analytics Tracker --}}
    @include('partials.pixel-tracker')
</head>
<body class="sf-body font-sans text-brand-navy antialiased">
    @include('partials.sattwik-header')

    {{-- No bottom padding here: the clearance for the fixed mobile nav lives on the
         footer instead, otherwise it shows up as a blank gap above the footer. --}}
    <main>
        {{ $slot }}
    </main>

    @include('partials.sattwik-footer')
    @include('partials.cart-drawer')
    @include('partials.quick-contact')
    @include('partials.toast')
    
    @livewireScripts

    {{-- Custom Body Tracking Scripts --}}
    @include('partials.pixel-body')
</body>
</html>
