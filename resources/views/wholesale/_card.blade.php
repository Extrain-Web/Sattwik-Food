{{-- Wholesale product card: everything visible, price only for verified wholesalers. --}}
@php $wsUrl = route('wholesale.products.show', $product); @endphp

<div class="group relative flex h-full flex-col overflow-hidden rounded-[16px] bg-white ring-1 ring-gray-100 transition duration-300 hover:-translate-y-1 hover:shadow-[0_22px_40px_-26px_rgba(15,23,42,0.55)] hover:ring-[rgba(var(--color-primary-rgb),0.35)]">
    <a href="{{ $wsUrl }}" wire:navigate class="relative block aspect-square overflow-hidden bg-[#fafafa]" aria-label="{{ $product->name }}">
        @if ($product->image)
            <img src="{{ image_url($product->image) }}" alt="{{ $product->name }}" loading="lazy" decoding="async"
                class="absolute inset-0 h-full w-full object-contain p-5 transition-transform duration-500 group-hover:scale-[1.05]">
        @else
            <span class="absolute inset-0 flex items-center justify-center text-gray-300"><i class="fa-regular fa-image text-4xl"></i></span>
        @endif
        @unless ($product->in_stock)
            <span class="absolute left-3 top-3 rounded-full bg-red-500 px-2.5 py-1 text-[11px] font-bold text-white">Out of stock</span>
        @endunless
        @if ($product->brand)
            <span class="absolute right-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-gray-600 ring-1 ring-gray-200">{{ $product->brand }}</span>
        @endif
    </a>

    <div class="flex flex-1 flex-col px-4 pb-4 pt-3.5">
        <h3 class="text-[14px] font-semibold uppercase leading-snug tracking-wide text-gray-900">
            <a href="{{ $wsUrl }}" wire:navigate class="line-clamp-2 transition-colors hover:text-[var(--color-primary)]">{{ $product->name }}</a>
        </h3>

        {{-- Price first on phones; two columns like the reference from sm up --}}
        <p class="mt-2.5 text-[13px] sm:hidden">
            @if ($canSeePrice)
                <span class="font-bold text-[var(--color-primary)]">৳{{ number_format((float) $product->price, 2) }}</span> <span class="text-gray-400">/ {{ $product->sales_unit }}</span>
            @else
                <span class="inline-flex items-center gap-1 font-semibold text-gray-400"><i class="fa-solid fa-lock text-[10px]"></i> Sign in for price</span>
            @endif
        </p>
        <div class="mt-2 grid grid-cols-1 gap-y-0.5 text-[12px] text-gray-600 sm:mt-3 sm:grid-cols-[1fr_auto] sm:gap-x-3 sm:gap-y-1">
            <span>@if ($product->sku)<b class="font-semibold text-gray-800">SKU:</b> {{ $product->sku }}@endif</span>
            <span class="hidden text-right sm:block">
                <b class="font-semibold text-gray-800">Price:</b>
                @if ($canSeePrice)
                    <span class="font-bold text-[var(--color-primary)]">৳{{ number_format((float) $product->price, 2) }}</span>
                @else
                    <span class="inline-flex items-center gap-1 text-gray-400"><i class="fa-solid fa-lock text-[9px]"></i> Sign in</span>
                @endif
            </span>
            <span><b class="font-semibold text-gray-800">Sales Unit:</b> {{ $product->sales_unit }}</span>
            <span class="sm:text-right">@if ($product->size)<b class="font-semibold text-gray-800">Size:</b> {{ $product->size }}@endif</span>
            <span><b class="font-semibold text-gray-800">Case Qty:</b> {{ $product->case_qty }}</span>
        </div>

        <div class="mt-auto pt-4">
            <a href="{{ $wsUrl }}" wire:navigate
                class="flex h-10 items-center justify-center gap-2 rounded-[10px] bg-gray-900 text-[13px] font-bold uppercase tracking-wider text-white transition-colors duration-200 group-hover:bg-[var(--color-primary)]">
                Quick view <i class="fa-solid fa-arrow-right text-[11px]"></i>
            </a>
        </div>
    </div>
</div>
