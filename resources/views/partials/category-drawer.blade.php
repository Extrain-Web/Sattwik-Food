<div id="category-drawer" class="fixed inset-0 z-[60] hidden">
    <div class="absolute inset-0 bg-brand-navy/50 opacity-0 transition-opacity duration-300" data-drawer-close></div>

    <div class="drawer-panel absolute inset-y-0 left-0 flex w-80 max-w-[85vw] -translate-x-full flex-col bg-white shadow-2xl transition-transform duration-300 ease-out">
        <div class="flex items-center justify-between border-b border-brand-navy/10 px-5 py-4">
            <h2 class="flex items-center gap-2 font-serif text-lg font-bold text-brand-navy">
                <i class="fa-solid fa-bars text-brand-orange"></i>
                Categories
            </h2>
            <button type="button" data-drawer-close aria-label="Close" class="flex h-8 w-8 items-center justify-center rounded-full text-brand-navy/50 hover:bg-brand-bg hover:text-brand-navy">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        @php
            $drawerCurrent = request('category');
            // Expand the group of the category being viewed; otherwise the first group.
            $drawerHasCurrent = collect($navCategories)->contains(fn ($c) => $c['slug'] === $drawerCurrent || collect($c['subcategories'] ?? [])->contains('slug', $drawerCurrent));
        @endphp
        <div class="flex-1 overflow-y-auto">
            @foreach ($navCategories as $navCategory)
                @php
                    $drawerSubs = $navCategory['subcategories'] ?? [];
                    $drawerOpen = $drawerCurrent === $navCategory['slug'] || collect($drawerSubs)->contains('slug', $drawerCurrent)
                        || (! $drawerHasCurrent && $loop->first);
                @endphp
                @if ($drawerSubs === [])
                    <a href="{{ route('shop', ['category' => $navCategory['slug']]) }}" wire:navigate class="flex items-center gap-3 border-b border-brand-navy/5 px-4 py-2.5 hover:bg-brand-bg transition-colors">
                        <img src="{{ image_url($navCategory['image'], urlencode($navCategory['name'])) }}" alt="{{ $navCategory['name'] }}" class="h-9 w-9 shrink-0 rounded-md object-cover shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                        <div class="min-w-0 flex-1">
                            <p class="text-[13px] font-semibold text-brand-navy leading-tight mb-0.5">{{ $navCategory['name'] }}</p>
                            <p class="text-[10px] font-medium text-brand-navy/40 leading-tight">{{ $navCategory['products_count'] }} items</p>
                        </div>
                        <i class="fa-solid fa-chevron-right shrink-0 text-brand-navy/20 text-[10px]"></i>
                    </a>
                @else
                    {{-- Major category: tap the name to shop it all, the chevron to expand its sub-categories --}}
                    <div class="border-b border-brand-navy/5" x-data="{ open: {{ $drawerOpen ? 'true' : 'false' }} }">
                        <div class="flex items-center">
                            <a href="{{ route('shop', ['category' => $navCategory['slug']]) }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3 px-4 py-2.5 transition-colors hover:bg-brand-bg">
                                <img src="{{ image_url($navCategory['image'], urlencode($navCategory['name'])) }}" alt="{{ $navCategory['name'] }}" class="h-9 w-9 shrink-0 rounded-full object-cover shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                                <div class="min-w-0 flex-1">
                                    <p class="mb-0.5 text-[13px] font-semibold leading-tight text-brand-navy">{{ $navCategory['name'] }}</p>
                                    <p class="text-[10px] font-medium leading-tight text-brand-navy/40">{{ count($drawerSubs) }} {{ \Illuminate\Support\Str::plural('category', count($drawerSubs)) }}</p>
                                </div>
                            </a>
                            <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-label="Show {{ $navCategory['name'] }} categories"
                                class="flex h-14 w-12 shrink-0 cursor-pointer items-center justify-center border-l border-brand-navy/5 text-brand-navy/40 hover:bg-brand-bg hover:text-brand-orange">
                                <span class="inline-grid transition-transform duration-200" :class="open && 'rotate-180'"><i class="fa-solid fa-chevron-down text-[11px]"></i></span>
                            </button>
                        </div>
                        <ul class="kd-tree-sub pb-1" x-show="open" x-collapse.duration.200ms @unless ($drawerOpen) x-cloak @endunless>
                            <li>
                                <a href="{{ route('shop', ['category' => $navCategory['slug']]) }}" wire:navigate class="font-semibold {{ $drawerCurrent === $navCategory['slug'] ? 'is-active' : '' }}">All {{ $navCategory['name'] }}</a>
                            </li>
                            @foreach ($drawerSubs as $drawerSub)
                                <li>
                                    <a href="{{ route('shop', ['category' => $drawerSub['slug']]) }}" wire:navigate class="{{ $drawerCurrent === $drawerSub['slug'] ? 'is-active' : '' }}">{{ $drawerSub['name'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="border-t border-brand-navy/10 p-4">
            <a href="{{ route('categories.index') }}" wire:navigate class="block rounded-md bg-brand-orange py-2.5 text-center text-sm font-semibold text-white hover:bg-brand-navy">
                View All Categories
            </a>
        </div>
    </div>
</div>
