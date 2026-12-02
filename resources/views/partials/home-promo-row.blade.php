{{--
    Promo banner row with fixed frames, like the reference design:
    two equal-width banners side by side (stacked on phones), each a fixed
    aspect ratio; artwork fills the frame (object-cover).
      Row 1 (after Flash Sale):  1080 × 590  → @include(..., ['ratio' => '1080 / 590'])
      Row 2 (after Best Sellers): 1080 × 398 → @include(..., ['ratio' => '1080 / 398'])
    Upload banners at these sizes in Admin → Banners for a pixel-perfect fit.
--}}
@php $ratio = $ratio ?? '1080 / 590'; @endphp
<section class="w-full">
    <div class="shell-c py-6 sm:py-8">
        <div class="grid grid-cols-1 gap-3 sm:gap-4 md:grid-cols-2">
            @foreach ($promos->take(2) as $promo)
                <a href="{{ $promo->link ?: route('shop') }}" class="hero-panel group relative block" style="aspect-ratio: {{ $ratio }};"
                    aria-label="{{ $promo->title ?: 'Sattwik Foods offer' }}"
                    data-ga-promotion="{{ json_encode(\App\Support\Ga4::promotion($promo)) }}">
                    <img src="{{ image_url($promo->image) }}" alt="{{ $promo->title ?: 'Sattwik Foods offer' }}" loading="lazy" decoding="async"
                        class="absolute inset-0 h-full w-full object-cover object-center transition-transform duration-700 group-hover:scale-[1.02]">
                </a>
            @endforeach
        </div>
    </div>
</section>
