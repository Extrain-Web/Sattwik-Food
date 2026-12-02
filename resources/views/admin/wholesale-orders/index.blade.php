<x-admin-layout title="Wholesale Orders - Sattwik Foods Admin">
    @php $all = $counts->sum(); @endphp

    <div>
        <h1 class="font-serif text-2xl font-bold">Wholesale Orders</h1>
        <p class="mt-1 text-sm text-brand-navy/60">Bulk orders placed by approved wholesalers from the Wholesale page.</p>
    </div>

    {{-- Status filter chips --}}
    <div class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('admin.wholesale-orders.index', array_filter(['search' => $search ?: null])) }}"
            class="rounded-full px-4 py-2 text-xs font-semibold ring-1 transition {{ ! $status ? 'bg-brand-navy text-white ring-brand-navy' : 'bg-white text-brand-navy ring-brand-navy/10 hover:ring-brand-orange' }}">
            All <span class="ml-1 opacity-60">{{ $all }}</span>
        </a>
        @foreach (\App\Models\WholesaleOrder::STATUSES as $key => $label)
            <a href="{{ route('admin.wholesale-orders.index', array_filter(['status' => $key, 'search' => $search ?: null])) }}"
                class="rounded-full px-4 py-2 text-xs font-semibold ring-1 transition {{ $status === $key ? 'bg-brand-navy text-white ring-brand-navy' : 'bg-white text-brand-navy ring-brand-navy/10 hover:ring-brand-orange' }}">
                {{ $label }} <span class="ml-1 opacity-60">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.wholesale-orders.index') }}" class="mt-4 flex flex-wrap items-center gap-2">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <div class="relative min-w-[240px] flex-1">
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-brand-navy/35"></i>
            <input type="text" name="search" value="{{ $search }}" placeholder="Search order no., name, company or phone…"
                class="w-full rounded-lg border border-brand-navy/15 bg-white py-2.5 pl-9 pr-3 text-sm focus:border-brand-orange focus:outline-none">
        </div>
        <button type="submit" class="rounded-lg bg-brand-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-orange cursor-pointer">Search</button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-brand-navy/5">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand-navy/[0.03] text-xs uppercase tracking-wide text-brand-navy/60">
                <tr>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Order</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Customer / Company</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Items</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Total</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Status</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Placed</th>
                    <th class="whitespace-nowrap px-4 py-3 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-brand-navy/5">
                @forelse ($orders as $o)
                    <tr class="transition hover:bg-brand-navy/[0.02] {{ $o->status === 'pending' ? 'bg-amber-50/40' : '' }}">
                        <td class="whitespace-nowrap px-4 py-3">
                            <a href="{{ route('admin.wholesale-orders.show', $o) }}" class="font-mono text-sm font-semibold text-brand-navy hover:text-brand-orange">{{ $o->order_number }}</a>
                        </td>
                        <td class="px-4 py-3">
                            <span class="block font-semibold text-brand-navy">{{ $o->name }}</span>
                            <span class="block text-xs text-brand-navy/55"><i class="fa-solid fa-store mr-1 text-[10px]"></i>{{ $o->company_name }} · {{ $o->phone }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-brand-navy/70">{{ $o->items_count }} products<br><span class="text-brand-navy/45">{{ $o->total_cases }} cases · {{ number_format($o->total_units) }} units</span></td>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold text-brand-navy">৳ {{ number_format((float) $o->total, 2) }}</td>
                        <td class="whitespace-nowrap px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $o->status_badge }}">{{ $o->status_label }}</span></td>
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-brand-navy/55">{{ $o->created_at->format('d M Y') }}<br><span class="text-brand-navy/40">{{ $o->created_at->diffForHumans() }}</span></td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <div class="flex items-center justify-end">
                                <a href="{{ route('admin.wholesale-orders.show', $o) }}" title="View order"
                                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-navy/5 text-brand-navy transition hover:bg-brand-orange hover:text-white">
                                    <i class="fa-regular fa-eye text-xs"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-14 text-center">
                            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand-navy/5 text-brand-navy/30"><i class="fa-solid fa-truck-ramp-box text-xl"></i></span>
                            <p class="mt-3 text-sm font-semibold text-brand-navy/60">No wholesale orders {{ $search || $status ? 'match these filters' : 'yet' }}.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">{{ $orders->links() }}</div>
</x-admin-layout>
