<x-layout title="Wholesale - Sattwik Foods" description="Sattwik Foods wholesale catalog: authentic USA & Korean beauty products in bulk. Verified wholesale customers can see prices and order by the case.">
    <div class="relative isolate"
        style="background:radial-gradient(60% 50% at 90% -5%, rgba(250, 204, 21, 0.06), transparent 70%),linear-gradient(180deg, #FFFFFF 0%, #FFFEF9 55%, #FFFCF2 100%)">

        {{-- ============ Hero ============ --}}
        <section class="shell-c pt-6 sm:pt-8">
            <div class="cta-band px-6 py-9 sm:px-10 sm:py-11">
                <div class="relative grid gap-8 lg:grid-cols-[1.3fr_1fr] lg:items-center">
                    <div>
                        <nav class="mb-4 flex items-center gap-2 text-xs text-white/50">
                            <a href="{{ route('home') }}" wire:navigate class="hover:text-white">Home</a>
                            <span>/</span>
                            <span class="text-white/80">Wholesale</span>
                        </nav>
                        <span class="cta-eyebrow"><i></i>Sattwik Foods Wholesale</span>
                        <h1 class="cta-h mt-3 sm:text-[34px]">Wholesale catalog —<br class="hidden sm:block"> order authentic products by the case.</h1>
                        <p class="cta-p max-w-xl">
                            {{ $productCount }} products imported directly from the USA &amp; South Korea.
                            @if ($canSeePrice) Your wholesale prices are shown below. @else Sign in with your verified wholesale account to see prices and order. @endif
                        </p>
                        <form action="{{ route('wholesale') }}" method="GET" class="mt-5 flex max-w-md items-center gap-2 rounded-[12px] bg-white/10 p-1.5 ring-1 ring-white/15">
                            @if ($current)<input type="hidden" name="section" value="{{ $current }}">@endif
                            <i class="fa-solid fa-magnifying-glass pl-2.5 text-sm text-white/50"></i>
                            <input type="text" name="q" value="{{ $search }}" placeholder="Search product, brand or SKU…"
                                class="min-w-0 flex-1 bg-transparent px-1 py-2 text-sm text-white placeholder-white/45 focus:outline-none">
                            <button type="submit" class="cta-primary !h-9 !px-4 !text-[13px]">Search</button>
                        </form>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ([
                            ['fa-tags', 'Special bulk pricing'],
                            ['fa-shield-halved', '100% authentic stock'],
                            ['fa-box', 'Order by the case'],
                            ['fa-truck-fast', 'Nationwide delivery'],
                        ] as [$icon, $text])
                            <div class="flex items-center gap-3 rounded-[14px] bg-white/[0.06] p-3.5 ring-1 ring-white/10">
                                <span class="svc-ico !h-10 !w-10 !rounded-[12px]"><i class="fa-solid {{ $icon }} text-sm"></i></span>
                                <span class="text-[13px] font-semibold leading-snug text-white">{{ $text }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            @include('wholesale._bar')
        </section>

        {{-- ============ Section tabs ============ --}}
        @if ($sections->count() > 1)
            <section class="shell-c pt-6">
                <div class="flex gap-2 overflow-x-auto pb-1">
                    <a href="{{ route('wholesale', array_filter(['q' => $search ?: null])) }}" wire:navigate
                        class="shrink-0 rounded-full px-4 py-2 text-[13px] font-semibold ring-1 transition {{ ! $current ? 'bg-gray-900 text-white ring-gray-900' : 'bg-white text-gray-700 ring-gray-200 hover:ring-[var(--color-primary)] hover:text-[var(--color-primary)]' }}">
                        All
                    </a>
                    @foreach ($sections as $s)
                        <a href="{{ route('wholesale', array_filter(['section' => $s->slug, 'q' => $search ?: null])) }}" wire:navigate
                            class="shrink-0 rounded-full px-4 py-2 text-[13px] font-semibold ring-1 transition {{ $current === $s->slug ? 'bg-gray-900 text-white ring-gray-900' : 'bg-white text-gray-700 ring-gray-200 hover:ring-[var(--color-primary)] hover:text-[var(--color-primary)]' }}">
                            {{ $s->name }}
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ============ Products by section ============ --}}
        <div class="shell-c pb-12 pt-6">
            @forelse ($groups as $group)
                <section class="{{ $loop->first ? '' : 'mt-11' }}">
                    <div class="mb-4 flex items-end justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="h-5 w-[3px] rounded-full" style="background: var(--color-primary)"></span>
                            <h2 class="text-xl font-extrabold tracking-tight text-gray-900 sm:text-2xl">{{ $group->title }}</h2>
                            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-500">{{ $group->products->count() }}</span>
                        </div>
                        @if ($group->section && ! $current && $groups->count() > 1)
                            <a href="{{ route('wholesale', ['section' => $group->section->slug]) }}" wire:navigate class="fs-seeall !h-9 !px-4 !text-[13px]">See all</a>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
                        @foreach ($group->products as $product)
                            @include('wholesale._card', ['product' => $product])
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="rounded-[20px] bg-white px-6 py-16 text-center ring-1 ring-gray-100">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[var(--color-primary-lightest)] text-[var(--color-primary)]"><i class="fa-solid fa-boxes-stacked text-2xl"></i></span>
                    <h2 class="mt-4 text-lg font-bold text-gray-900">{{ $search ? 'No products match "'.$search.'"' : 'Wholesale products are coming soon' }}</h2>
                    <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">
                        @if ($search) Try another name, brand or SKU. @else Our wholesale catalog is being prepared. Apply now and we will contact you with the latest price list. @endif
                    </p>
                    <div class="mt-5 flex flex-wrap justify-center gap-3">
                        @if ($search)
                            <a href="{{ route('wholesale') }}" wire:navigate class="fs-seeall">Clear search</a>
                        @else
                            <a href="{{ route('wholesale.apply') }}" wire:navigate class="cta-primary">Apply for wholesale <i class="fa-solid fa-arrow-right text-xs"></i></a>
                        @endif
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</x-layout>
