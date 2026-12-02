@props(['product'])

@php
    $isWishlisted = in_array($product->id, $wishlistIds ?? []);
    $discount = $product->discount_percent;
    $isHot = $product->is_best_seller || $product->is_top_selling;
    $productUrl = route('products.show', $product);
    $availableStock = $product->available_stock;
    $inStock = $availableStock > 0;
    $lowStock = $inStock && $availableStock <= 10;

    // Real sales only: admin "optimized" metrics, otherwise the summed order quantity.
    $sold = $product->sales_metrics_mode === 'optimized'
        ? $product->display_sold_count
        : (int) ($product->order_items_sum_quantity ?? 0);
@endphp

<div data-product-card data-product-url="{{ $productUrl }}"
    class="pc group relative flex h-full flex-col overflow-hidden bg-white transition-colors duration-300"
    data-ga-item="{{ json_encode(\App\Support\Ga4::item($product)) }}">

    <a href="{{ $productUrl }}" wire:navigate class="pc-pic" aria-label="{{ $product->name }}">
        <span class="pc-pic-inner">
            <img src="{{ image_url($product->main_image) }}" alt="{{ $product->name }}"
                width="430" height="430" loading="lazy" decoding="async"
                class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.06]">
        </span>
    </a>

    <div class="pointer-events-none absolute left-3 top-3 z-20 flex flex-col items-start gap-2">
        @if ($discount)
            <span class="pc-badge-off">{{ $discount }}%</span>
        @endif
        @if (! $inStock)
            <span class="pc-badge-out">Out of stock</span>
        @elseif ($lowStock)
            <span class="pc-badge-low">Only {{ $availableStock }} left!</span>
        @endif
    </div>

    @if ($isHot)
        <span class="pc-badge-top pointer-events-none absolute right-3 top-3 z-20">
            <i class="fa-solid fa-arrow-trend-up text-[11px]"></i>Top Selling
        </span>
    @endif

    <div class="pc-body relative mt-auto flex flex-1 flex-col gap-1.5 px-4 pb-4 pt-4">
        <div class="pc-notch">
            <button type="button"
                data-wishlist-toggle
                data-product-name="{{ $product->name }}"
                data-toggle-url="{{ route('wishlist.toggle', $product) }}"
                aria-label="{{ $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}"
                aria-pressed="{{ $isWishlisted ? 'true' : 'false' }}"
                class="pc-icon wishlist-btn {{ $isWishlisted ? 'is-on' : '' }}">
                <i class="fa-solid fa-heart text-[14px]" style="{{ $isWishlisted ? '' : 'display: none;' }}"></i>
                <i class="fa-regular fa-heart text-[14px]" style="{{ $isWishlisted ? 'display: none;' : '' }}"></i>
            </button>
            <a href="{{ $productUrl }}" wire:navigate aria-label="View details" class="pc-icon">
                <i class="fa-solid fa-shuffle text-[14px]"></i>
            </a>
        </div>

        <h3 class="pc-name">
            <a href="{{ $productUrl }}" wire:navigate class="transition-colors hover:text-[var(--color-primary)]">{{ $product->name }}</a>
        </h3>

        <div class="flex items-baseline gap-2">
            <span class="pc-price">৳ {{ number_format((float) $product->price, fmod((float) $product->price, 1) ? 2 : 0) }}</span>
            @if ($discount)
                <span class="pc-price-old">৳ {{ number_format((float) $product->old_price, fmod((float) $product->old_price, 1) ? 2 : 0) }}</span>
            @endif
            @if ($sold > 0)
                <span class="pc-sold">{{ number_format($sold) }} sold</span>
            @endif
        </div>

        <div class="relative z-20 mt-1 flex items-center gap-2">
            @if ($product->hasVariants())
                <a href="{{ $productUrl }}" wire:navigate class="pc-cart">
                    <i class="fa-solid fa-bag-shopping text-[15px]"></i>Add to Cart
                </a>
            @else
                <form action="{{ route('cart.add', $product) }}" method="POST" class="flex min-w-0 flex-auto" data-add-to-cart data-product-name="{{ $product->name }}">
                    @csrf
                    <button type="submit" class="pc-cart" @disabled(! $inStock)>
                        <i class="fa-solid fa-bag-shopping text-[15px]"></i>{{ $inStock ? 'Add to Cart' : 'Sold Out' }}
                    </button>
                </form>
            @endif
            <a href="{{ $productUrl }}" wire:navigate aria-label="Quick view" class="pc-icon pc-icon-lg">
                <i class="fa-regular fa-eye text-[15px]"></i>
            </a>
        </div>
    </div>
</div>
