<x-layout>
    @php
        $taka = fn ($n) => '৳ '.strtr(number_format((float) $n, fmod((float) $n, 1) ? 2 : 0), ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);

        // Gold "»»" ornament either side of each section title, as in the design.
        $orn = '<svg viewBox="0 0 46 16" fill="currentColor" aria-hidden="true"><path d="M0 7h22v2H0z" opacity=".55"/><path d="M20 2l7 6-7 6h4l7-6-7-6zM29 2l7 6-7 6h4l7-6-7-6z"/><circle cx="43" cy="8" r="2.4"/></svg>';

        $why = [
            ['icon' => 'fa-solid fa-cow', 'text' => 'বিশ্বস্ত খামারের দুধ থেকে'],
            ['icon' => 'fa-solid fa-leaf', 'text' => '১০০% প্রাকৃতিক'],
            ['icon' => 'fa-solid fa-shield-halved', 'text' => 'নিরাপদ ও স্বাস্থ্যসম্মত'],
            ['icon' => 'fa-solid fa-bowl-food', 'text' => 'রান্নায় আনে অসাধারণ স্বাদ'],
        ];

        $uses = [
            ['image' => 'images/sattwik/food-biryani.webp', 'label' => 'পোলাও ও বিরিয়ানি'],
            ['image' => 'images/sattwik/food-halwa.webp', 'label' => 'মিষ্টান্ন ও হালুয়া'],
        ];
    @endphp

    {{-- ===================== Hero banner (Admin → Banners → Hero) ===================== --}}
    @if ($heroBanners->isNotEmpty())
        <section class="sf-hero" aria-label="ব্যানার">
            @if ($heroBanners->count() === 1)
                @php $hero = $heroBanners->first(); @endphp
                <a href="{{ $hero->link ?: '#products' }}" class="sf-hero-single sf-hero-frame" style="--hero-bg: url('{{ image_url($hero->image) }}')" aria-label="{{ $hero->title ?: 'Sattwik Foods' }}">
                    <img src="{{ image_url($hero->image) }}" alt="{{ $hero->title ?: 'Sattwik Foods গাওয়া ঘি' }}" width="1600" height="900" fetchpriority="high" decoding="async">
                </a>
            @else
                <div class="swiper hero-swiper">
                    <div class="swiper-wrapper">
                        @foreach ($heroBanners as $hero)
                            <div class="swiper-slide">
                                <a href="{{ $hero->link ?: '#products' }}" class="sf-hero-frame w-full" style="--hero-bg: url('{{ image_url($hero->image) }}')" aria-label="{{ $hero->title ?: 'Sattwik Foods' }}">
                                    <img src="{{ image_url($hero->image) }}" alt="{{ $hero->title ?: 'Sattwik Foods' }}" decoding="async" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                                </a>
                            </div>
                        @endforeach
                    </div>
                    <div class="swiper-pagination"></div>
                    <button type="button" class="hero-prev sf-hero-arrow left-3 md:left-5" aria-label="আগের ব্যানার"><i class="fa-solid fa-chevron-left text-sm"></i></button>
                    <button type="button" class="hero-next sf-hero-arrow right-3 md:right-5" aria-label="পরের ব্যানার"><i class="fa-solid fa-chevron-right text-sm"></i></button>
                </div>
            @endif
        </section>
    @endif

    {{-- ===================== Pack list ===================== --}}
    <section id="products" class="sf-sec scroll-mt-24">
        <div class="sf-wrap">
            <h2 class="sf-title">
                <span class="sf-title-orn">{!! $orn !!}</span>
                পছন্দের প্যাক বেছে নিন
                <span class="sf-title-orn is-right">{!! $orn !!}</span>
            </h2>

            @if ($products->isEmpty())
                <p class="py-10 text-center text-lg text-[var(--sf-ink-soft)]">শীঘ্রই নতুন প্যাক আসছে।</p>
            @else
                <div class="sf-packs">
                    @foreach ($products as $product)
                        @php
                            $url = route('products.show', $product);
                            $inStock = $product->available_stock > 0;
                            $discount = $product->discount_percent;
                        @endphp
                        <article class="sf-pack" data-product-card data-product-url="{{ $url }}">
                            <a href="{{ $url }}" class="sf-pack-pic" aria-label="{{ $product->name }}">
                                <img src="{{ image_url($product->main_image) }}" alt="{{ $product->name }}" width="410" height="512" loading="lazy" decoding="async">
                                @if (! $inStock)
                                    <span class="sf-pack-tag !bg-gray-600">স্টক শেষ</span>
                                @elseif ($discount)
                                    <span class="sf-pack-tag">{{ $discount }}% ছাড়</span>
                                @endif
                            </a>
                            <div class="sf-pack-body">
                                @php [$packName, $packSize] = array_pad(array_map('trim', explode('—', $product->name, 2)), 2, null); @endphp
                                <h3 class="sf-pack-name"><a href="{{ $url }}" class="hover:text-[var(--sf-red)]">{{ $packName }}</a></h3>
                                @if ($packSize)
                                    <p class="sf-pack-size">{{ $packSize }}</p>
                                @endif
                                <p class="sf-pack-price">
                                    {{ $taka($product->price) }}
                                    @if ($discount)
                                        <span class="sf-pack-old">{{ $taka($product->old_price) }}</span>
                                    @endif
                                </p>

                                @if ($product->hasVariants())
                                    <div class="sf-pack-actions !grid-cols-1">
                                        <a href="{{ $url }}" class="sf-btn sf-btn-primary"><i class="fa-solid fa-cart-shopping"></i>অর্ডার করুন</a>
                                    </div>
                                @else
                                    <form action="{{ route('cart.add', $product) }}" method="POST" class="sf-pack-actions" data-add-to-cart data-product-name="{{ $product->name }}">
                                        @csrf
                                        <button type="submit" class="sf-btn sf-btn-ghost" @disabled(! $inStock)>
                                            <i class="fa-solid fa-cart-plus"></i>কার্টে যোগ
                                        </button>
                                        <button type="submit" name="redirect" value="checkout" class="sf-btn sf-btn-primary" @disabled(! $inStock)>
                                            <i class="fa-solid fa-bag-shopping"></i>এখনই কিনুন
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="sf-more">
                <a href="{{ route('shop') }}">সব প্রোডাক্ট দেখুন <i class="fa-solid fa-arrow-right-long"></i></a>
            </div>
        </div>
    </section>

    {{-- ===================== Why Sattwik ===================== --}}
    <section class="sf-sec !pt-0">
        <div class="sf-wrap">
            <h2 class="sf-title">
                <span class="sf-title-orn">{!! $orn !!}</span>
                <span>কেন <span class="sf-latin">Sattwik Foods</span>-এর গাওয়া ঘি?</span>
                <span class="sf-title-orn is-right">{!! $orn !!}</span>
            </h2>
            <div class="sf-why">
                @foreach ($why as $item)
                    <div class="sf-why-card">
                        <span class="sf-why-ico"><i class="{{ $item['icon'] }}"></i></span>
                        <p class="sf-why-text">{{ $item['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===================== Uses ===================== --}}
    <section class="sf-sec !pt-0">
        <div class="sf-wrap">
            <h2 class="sf-title">
                <span class="sf-title-orn">{!! $orn !!}</span>
                প্রতিটি রান্নায় স্বাদের ছোঁয়া
                <span class="sf-title-orn is-right">{!! $orn !!}</span>
            </h2>
            <div class="sf-uses">
                @foreach ($uses as $use)
                    <figure class="sf-use">
                        <img src="{{ asset($use['image']) }}" alt="{{ $use['label'] }}" loading="lazy" decoding="async">
                        <figcaption class="sf-use-label">{{ $use['label'] }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
</x-layout>
