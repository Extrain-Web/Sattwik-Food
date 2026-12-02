<x-admin-layout title="Incomplete Orders - Sattwik Foods Admin">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-serif text-2xl font-bold">Incomplete Orders</h1>
            <p class="mt-0.5 text-sm text-brand-navy/60">
                Shoppers who entered their phone number at checkout but did not place the order. Call or WhatsApp them to recover the sale.
            </p>
        </div>
    </div>

    {{-- Stats --}}
    <div class="mt-4 grid gap-3 sm:grid-cols-3">
        <div class="rounded border border-brand-navy/10 bg-white p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-navy/50">Waiting for follow-up</p>
            <p class="mt-1 text-2xl font-bold text-brand-orange">৳{{ number_format($stats['open_value']) }}</p>
            <p class="text-xs text-brand-navy/50">{{ $counts['abandoned'] + $counts['contacted'] }} carts (new + contacted)</p>
        </div>
        <div class="rounded border border-brand-navy/10 bg-white p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-navy/50">Recovered sales</p>
            <p class="mt-1 text-2xl font-bold text-green-600">৳{{ number_format($stats['recovered_value']) }}</p>
            <p class="text-xs text-brand-navy/50">{{ $counts['recovered'] }} orders</p>
        </div>
        <div class="rounded border border-brand-navy/10 bg-white p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-navy/50">Recovery rate</p>
            <p class="mt-1 text-2xl font-bold text-brand-navy">{{ $stats['recovery_rate'] }}%</p>
            <p class="text-xs text-brand-navy/50">of all incomplete checkouts</p>
        </div>
    </div>

    {{-- Tabs --}}
    @php
        $tabs = [
            'abandoned' => ['Abandoned', 'fa-cart-arrow-down'],
            'live' => ['Checking out now', 'fa-circle-dot'],
            'contacted' => ['Contacted', 'fa-phone'],
            'recovered' => ['Recovered', 'fa-circle-check'],
            'lost' => ['Lost', 'fa-ban'],
            'all' => ['All', 'fa-list'],
        ];
    @endphp
    <div class="mt-4 flex flex-wrap items-center gap-2">
        @foreach ($tabs as $key => [$label, $icon])
            <a href="{{ route('admin.abandoned-checkouts.index', array_filter(['tab' => $key, 'search' => request('search')])) }}"
                class="flex items-center gap-2 rounded border px-3 py-1.5 text-xs font-semibold transition
                    {{ $tab === $key ? 'border-brand-orange bg-brand-orange text-white' : 'border-brand-navy/15 text-brand-navy hover:border-brand-orange hover:text-brand-orange' }}">
                <i class="fa-solid {{ $icon }} text-[10px]"></i>
                {{ $label }}
                <span class="rounded px-1.5 py-0.5 text-[10px] {{ $tab === $key ? 'bg-white/20' : 'bg-brand-navy/5' }}">{{ $counts[$key] }}</span>
            </a>
        @endforeach

        <form action="{{ route('admin.abandoned-checkouts.index') }}" class="ml-auto flex gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Phone, name, email..."
                class="w-52 rounded border border-brand-navy/15 px-3 py-1.5 text-sm focus:border-brand-orange focus:outline-none">
            <button type="submit" class="rounded bg-brand-navy px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-brand-orange">Search</button>
        </form>
    </div>

    @if ($tab === 'live')
        <p class="mt-3 rounded border border-blue-100 bg-blue-50 px-4 py-2 text-xs text-blue-700">
            These shoppers were active on the checkout page in the last {{ \App\Models\AbandonedCheckout::ABANDON_AFTER_MINUTES }} minutes and may still finish the order themselves. They move to "Abandoned" after {{ \App\Models\AbandonedCheckout::ABANDON_AFTER_MINUTES }} minutes without an order.
        </p>
    @endif

    {{-- List --}}
    <div class="mt-4 space-y-3">
        @forelse ($checkouts as $checkout)
            @php
                $badge = match (true) {
                    $checkout->isInProgress() => ['Checking out now', 'bg-blue-100 text-blue-700'],
                    $checkout->status === 'new' => ['Abandoned', 'bg-amber-100 text-amber-700'],
                    $checkout->status === 'contacted' => ['Contacted', 'bg-indigo-100 text-indigo-700'],
                    $checkout->status === 'recovered' => ['Recovered', 'bg-green-100 text-green-700'],
                    default => ['Lost', 'bg-red-100 text-red-700'],
                };
            @endphp
            <div class="rounded border border-brand-navy/10 bg-white p-4" x-data="{ note: false }">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-base font-bold text-brand-navy">{{ $checkout->name ?: 'No name given' }}</span>
                            <span class="rounded px-2 py-0.5 text-[11px] font-semibold {{ $badge[1] }}">{{ $badge[0] }}</span>
                            <span class="text-xs text-brand-navy/40">#{{ $checkout->id }}</span>
                        </div>
                        <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-brand-navy/70">
                            <a href="tel:{{ $checkout->phone }}" class="font-semibold text-brand-navy hover:text-brand-orange"><i class="fa-solid fa-phone text-xs"></i> {{ $checkout->phone }}</a>
                            @if ($checkout->email)<span><i class="fa-solid fa-envelope text-xs"></i> {{ $checkout->email }}</span>@endif
                            @if ($checkout->address || $checkout->city)
                                <span><i class="fa-solid fa-location-dot text-xs"></i> {{ collect([$checkout->address, $checkout->thana, $checkout->city])->filter()->implode(', ') }}</span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-brand-navy/50">
                            Last activity {{ $checkout->last_activity_at?->diffForHumans() }} ({{ $checkout->last_activity_at?->format('d M Y, h:i A') }})
                            @if ($checkout->contacted_at) · contacted {{ $checkout->contacted_at->diffForHumans() }} @endif
                            @if ($checkout->order)
                                · order <a href="{{ route('admin.orders.show', $checkout->order) }}" class="font-semibold text-green-700 hover:underline">{{ $checkout->order->order_number }}</a>
                            @endif
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-lg font-bold text-brand-orange">৳{{ number_format($checkout->subtotal) }}</p>
                        <p class="text-xs text-brand-navy/50">{{ $checkout->itemCount() }} item(s)</p>
                    </div>
                </div>

                {{-- Items --}}
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($checkout->items as $item)
                        <div class="flex items-center gap-2 rounded border border-brand-navy/10 bg-brand-navy/[0.02] py-1 pl-1 pr-3">
                            <img src="{{ image_url($item['image'] ?? null) }}" alt="" class="h-9 w-9 rounded object-cover">
                            <div class="text-xs leading-tight">
                                <p class="max-w-[220px] truncate font-semibold">{{ $item['name'] }}</p>
                                <p class="text-brand-navy/60">
                                    {{ $item['quantity'] }} × ৳{{ number_format($item['price']) }}
                                    @if (! empty($item['options'])) · {{ collect($item['options'])->map(fn ($v, $k) => "$k: $v")->implode(', ') }} @endif
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($checkout->notes)
                    <p class="mt-2 text-xs text-brand-navy/60"><b>Customer note:</b> {{ $checkout->notes }}</p>
                @endif
                @if ($checkout->admin_note)
                    <p class="mt-2 rounded bg-amber-50 px-3 py-1.5 text-xs text-amber-800"><b>Admin note:</b> {{ $checkout->admin_note }}</p>
                @endif

                {{-- Actions --}}
                <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-brand-navy/5 pt-3">
                    <a href="tel:{{ $checkout->phone }}"
                        class="flex items-center gap-1.5 rounded border border-brand-navy/15 px-3 py-1.5 text-xs font-semibold transition hover:border-brand-orange hover:text-brand-orange">
                        <i class="fa-solid fa-phone"></i> Call
                    </a>
                    <a href="{{ $checkout->whatsappUrl() }}" target="_blank" rel="noopener"
                        class="flex items-center gap-1.5 rounded bg-green-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-green-700">
                        <i class="fa-brands fa-whatsapp"></i> WhatsApp
                    </a>

                    @if ($checkout->status !== 'recovered')
                        <a href="{{ route('admin.abandoned-checkouts.convert', $checkout) }}"
                            class="flex items-center gap-1.5 rounded bg-brand-orange px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-brand-navy">
                            <i class="fa-solid fa-cart-plus"></i> Create order
                        </a>

                        @foreach (['contacted' => ['Mark contacted', 'fa-check'], 'lost' => ['Mark lost', 'fa-ban'], 'new' => ['Reopen', 'fa-rotate-left']] as $status => [$label, $icon])
                            @continue($checkout->status === $status || ($status === 'new' && $checkout->status === 'new'))
                            <form action="{{ route('admin.abandoned-checkouts.update', $checkout) }}" method="POST">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $status }}">
                                <button type="submit"
                                    class="flex items-center gap-1.5 rounded border border-brand-navy/15 px-3 py-1.5 text-xs font-semibold transition hover:border-brand-orange hover:text-brand-orange">
                                    <i class="fa-solid {{ $icon }}"></i> {{ $label }}
                                </button>
                            </form>
                        @endforeach
                    @endif

                    <button type="button" @click="note = !note"
                        class="flex items-center gap-1.5 rounded border border-brand-navy/15 px-3 py-1.5 text-xs font-semibold transition hover:border-brand-orange hover:text-brand-orange">
                        <i class="fa-solid fa-note-sticky"></i> Note
                    </button>

                    <form action="{{ route('admin.abandoned-checkouts.destroy', $checkout) }}" method="POST" class="ml-auto"
                        onsubmit="return confirm('Delete this incomplete order?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="rounded px-2 py-1.5 text-xs text-red-500 transition hover:bg-red-50" title="Delete">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </form>
                </div>

                <form x-show="note" x-cloak action="{{ route('admin.abandoned-checkouts.update', $checkout) }}" method="POST" class="mt-2 flex gap-2">
                    @csrf @method('PATCH')
                    <input type="text" name="admin_note" value="{{ $checkout->admin_note }}" maxlength="2000" placeholder="e.g. Called, will order after salary day"
                        class="flex-1 rounded border border-brand-navy/15 px-3 py-1.5 text-sm focus:border-brand-orange focus:outline-none">
                    <button type="submit" class="rounded bg-brand-navy px-4 py-1.5 text-xs font-semibold text-white hover:bg-brand-orange">Save note</button>
                </form>
            </div>
        @empty
            <div class="rounded border border-dashed border-brand-navy/15 bg-white px-4 py-12 text-center text-sm text-brand-navy/50">
                <i class="fa-solid fa-cart-arrow-down mb-2 text-2xl text-brand-navy/20"></i>
                <p>No incomplete orders here.</p>
                <p class="mt-1 text-xs">They appear when a shopper types a valid phone number on the checkout page and leaves without ordering.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $checkouts->links() }}</div>
</x-admin-layout>
