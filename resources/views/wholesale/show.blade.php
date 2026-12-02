<x-layout title="{{ $product->name }} - Sattwik Foods Wholesale" description="{{ \Illuminate\Support\Str::limit(strip_tags($product->description ?: $product->name), 150) }}">
    @php
        $gallery = $product->gallery;
        $isWholesaler = auth()->user()?->isWholesaler();
    @endphp

    <div class="relative isolate"
        style="background:radial-gradient(60% 50% at 90% -5%, rgba(250, 204, 21, 0.06), transparent 70%),linear-gradient(180deg, #FFFFFF 0%, #FFFEF9 55%, #FFFCF2 100%)">
        <div class="shell-c pt-5">
            <nav class="flex flex-wrap items-center gap-2 text-xs text-gray-400">
                <a href="{{ route('home') }}" wire:navigate class="hover:text-[var(--color-primary)]">Home</a>
                <span>/</span>
                <a href="{{ route('wholesale') }}" wire:navigate class="hover:text-[var(--color-primary)]">Wholesale</a>
                @if ($product->section)
                    <span>/</span>
                    <a href="{{ route('wholesale', ['section' => $product->section->slug]) }}" wire:navigate class="hover:text-[var(--color-primary)]">{{ $product->section->name }}</a>
                @endif
                <span>/</span>
                <span class="line-clamp-1 text-gray-600">{{ $product->name }}</span>
            </nav>
            @include('wholesale._bar')
        </div>

        <section class="shell-c py-6 sm:py-8">
            <div class="grid gap-6 rounded-[22px] bg-white p-4 shadow-[0_18px_40px_-30px_rgba(15,23,42,0.45)] ring-1 ring-gray-100 sm:p-7 lg:grid-cols-[1fr_1.1fr] lg:gap-10">
                {{-- Gallery --}}
                <div x-data="{ active: 0 }">
                    <div class="relative aspect-square overflow-hidden rounded-[16px] bg-[#fafafa] ring-1 ring-gray-100">
                        @forelse ($gallery as $i => $img)
                            <img x-show="active === {{ $i }}" @if ($i) style="display:none" @endif src="{{ image_url($img) }}" alt="{{ $product->name }}"
                                class="absolute inset-0 h-full w-full object-contain p-6">
                        @empty
                            <span class="absolute inset-0 flex items-center justify-center text-gray-300"><i class="fa-regular fa-image text-6xl"></i></span>
                        @endforelse
                        @unless ($product->in_stock)
                            <span class="absolute left-4 top-4 rounded-full bg-red-500 px-3 py-1 text-xs font-bold text-white">Out of stock</span>
                        @endunless
                    </div>
                    @if (count($gallery) > 1)
                        <div class="mt-3 flex gap-2 overflow-x-auto">
                            @foreach ($gallery as $i => $img)
                                <button type="button" @click="active = {{ $i }}"
                                    :class="active === {{ $i }} ? 'ring-2 ring-[var(--color-primary)]' : 'ring-1 ring-gray-200 hover:ring-gray-300'"
                                    class="h-16 w-16 shrink-0 cursor-pointer overflow-hidden rounded-[10px] bg-[#fafafa]">
                                    <img src="{{ image_url($img) }}" alt="" class="h-full w-full object-contain p-1.5">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Details --}}
                <div class="flex flex-col">
                    <h1 class="text-2xl font-extrabold uppercase leading-tight tracking-tight text-gray-900 sm:text-[30px]">{{ $product->name }}</h1>
                    @if ($product->brand)
                        <p class="mt-2 text-sm font-bold uppercase tracking-wider text-gray-500">{{ $product->brand }}</p>
                    @endif

                    <dl class="mt-5 grid grid-cols-2 gap-x-6 gap-y-3 border-y border-gray-100 py-4 text-sm">
                        @foreach ([
                            ['SKU', $product->sku],
                            ['Size', $product->size],
                            ['Case Quantity', $product->case_qty.' '.$product->sales_unit],
                            ['Sales Unit', $product->sales_unit],
                            ['Minimum order', $product->min_cases.' '.\Illuminate\Support\Str::plural('case', $product->min_cases)],
                            ['Availability', $product->in_stock ? 'In stock' : 'Out of stock'],
                        ] as [$label, $value])
                            @if (filled($value))
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">{{ $label }}</dt>
                                    <dd class="mt-0.5 font-semibold {{ $label === 'Availability' ? ($product->in_stock ? 'text-emerald-600' : 'text-red-500') : 'text-gray-800' }}">{{ $value }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>

                    @if ($product->description)
                        <div class="mt-4 whitespace-pre-line text-sm leading-relaxed text-gray-600">{{ $product->description }}</div>
                    @endif

                    {{-- Price / sign-in box --}}
                    @if ($canSeePrice)
                        <div class="mt-6 rounded-[16px] bg-[var(--color-primary-lightest)] p-5 ring-1 ring-[rgba(var(--color-primary-rgb),0.18)]"
                            x-data="{ cases: {{ max(1, (int) $product->min_cases) }}, min: {{ max(1, (int) $product->min_cases) }}, unit: {{ (float) $product->price }}, perCase: {{ (int) $product->case_qty }} }">
                            <div class="flex flex-wrap items-end justify-between gap-3">
                                <div>
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Wholesale price</p>
                                    <p class="mt-1 text-3xl font-extrabold text-[var(--color-primary)]">৳{{ number_format((float) $product->price, 2) }} <span class="text-sm font-semibold text-gray-500">/ {{ $product->sales_unit }}</span></p>
                                </div>
                                <p class="rounded-[10px] bg-white px-3 py-2 text-sm text-gray-600 ring-1 ring-gray-100">
                                    1 case = {{ $product->case_qty }} {{ $product->sales_unit }} = <b class="text-gray-900">৳{{ number_format($product->case_price, 2) }}</b>
                                </p>
                            </div>

                            @if ($isWholesaler && $product->in_stock)
                                <form action="{{ route('wholesale.cart.add', $product) }}" method="POST" class="mt-5">
                                    @csrf
                                    <label class="text-xs font-semibold text-gray-600">Number of cases</label>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-3">
                                        <div class="flex h-11 items-center rounded-[10px] bg-white ring-1 ring-gray-200">
                                            <button type="button" @click="cases = Math.max(min, cases - 1)" class="h-full w-11 cursor-pointer text-gray-500 hover:text-[var(--color-primary)]" aria-label="Fewer cases"><i class="fa-solid fa-minus text-xs"></i></button>
                                            <input type="number" name="cases" x-model.number="cases" :min="min" max="9999" required class="h-full w-16 border-x border-gray-100 text-center text-sm font-bold focus:outline-none">
                                            <button type="button" @click="cases = Math.min(9999, (cases || 0) + 1)" class="h-full w-11 cursor-pointer text-gray-500 hover:text-[var(--color-primary)]" aria-label="More cases"><i class="fa-solid fa-plus text-xs"></i></button>
                                        </div>
                                        <button type="submit" class="cta-primary !h-11 flex-1 cursor-pointer justify-center sm:flex-none">
                                            <i class="fa-solid fa-cart-plus"></i> Add to wholesale cart
                                        </button>
                                    </div>
                                    <p class="mt-3 text-sm text-gray-600">
                                        <span x-text="cases * perCase"></span> {{ $product->sales_unit }} ·
                                        Total <b class="text-gray-900">৳<span x-text="(cases * perCase * unit).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span></b>
                                        @if ($product->min_cases > 1)<span class="text-xs text-gray-400">(minimum {{ $product->min_cases }} cases)</span>@endif
                                    </p>
                                </form>
                            @elseif (! $product->in_stock)
                                <p class="mt-4 rounded-[10px] bg-white px-4 py-3 text-sm font-semibold text-red-500 ring-1 ring-red-100"><i class="fa-solid fa-circle-exclamation mr-1"></i> Out of stock — contact us for the next shipment.</p>
                            @else
                                <p class="mt-4 text-xs text-gray-500"><i class="fa-solid fa-eye mr-1"></i> Admin preview — only wholesaler accounts can order.</p>
                            @endif
                        </div>
                    @else
                        <div class="relative mt-6 overflow-hidden rounded-[16px] bg-[#e9f3f8] p-5 sm:p-6">
                            <i class="fa-solid fa-boxes-stacked pointer-events-none absolute -bottom-3 -right-2 text-[88px] text-[#1f6f99]/10"></i>
                            <p class="relative text-[15px] font-bold text-[#123a52]">Interested in exclusive deals &amp; prices?</p>
                            <p class="relative mt-1 text-sm text-[#123a52]/70">Prices are only shown to verified wholesale customers.</p>
                            <div class="relative mt-4 flex flex-wrap items-center gap-3">
                                @auth
                                    {{-- Signed in with a retail account: signing out is the way to the wholesale login. --}}
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-full bg-[#2f86b5] px-7 text-sm font-semibold text-white shadow-[0_10px_22px_-12px_rgba(47,134,181,0.9)] transition hover:bg-[#256f97]">
                                            <i class="fa-solid fa-arrow-right-from-bracket"></i> Sign out to use a wholesale account
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('wholesale.login', ['redirect' => '/'.ltrim(request()->path(), '/')]) }}" wire:navigate
                                        class="inline-flex h-11 items-center gap-2 rounded-full bg-[#2f86b5] px-7 text-sm font-semibold text-white shadow-[0_10px_22px_-12px_rgba(47,134,181,0.9)] transition hover:bg-[#256f97]">
                                        <i class="fa-solid fa-right-to-bracket"></i> Wholesale Customer Sign In
                                    </a>
                                @endauth
                                <a href="{{ route('wholesale.apply') }}" wire:navigate class="text-sm font-semibold text-[#123a52] underline-offset-4 hover:underline">Not a wholesaler yet? Apply</a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        @if ($related->isNotEmpty())
            <section class="shell-c pb-12">
                <div class="mb-4 flex items-center gap-2.5">
                    <span class="h-5 w-[3px] rounded-full" style="background: var(--color-primary)"></span>
                    <h2 class="text-xl font-extrabold tracking-tight text-gray-900">More from {{ $product->section?->name ?? 'wholesale' }}</h2>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($related as $item)
                        @include('wholesale._card', ['product' => $item])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layout>
