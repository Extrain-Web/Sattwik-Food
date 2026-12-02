<x-admin-layout title="Wholesale Products - Sattwik Foods Admin">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold">Wholesale Products</h1>
            <p class="mt-1 text-sm text-brand-navy/60">{{ $total }} products · {{ $activeCount }} visible on the wholesale page. Separate from your retail shop.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.wholesale-sections.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-brand-navy/15 bg-white px-4 py-2 text-sm font-semibold text-brand-navy transition hover:border-brand-orange hover:text-brand-orange">
                <i class="fa-solid fa-layer-group text-xs"></i> Sections
            </a>
            <a href="{{ route('admin.wholesale-products.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-orange px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-navy">
                <i class="fa-solid fa-plus text-xs"></i> Add product
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.wholesale-products.index') }}" class="mt-6 flex flex-wrap items-center gap-2">
        <div class="relative min-w-[240px] flex-1">
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-brand-navy/35"></i>
            <input type="text" name="search" value="{{ $search }}" placeholder="Search name, SKU or brand…"
                class="w-full rounded-lg border border-brand-navy/15 bg-white py-2.5 pl-9 pr-3 text-sm focus:border-brand-orange focus:outline-none">
        </div>
        <select name="section" class="rounded-lg border border-brand-navy/15 bg-white px-3 py-2.5 text-sm focus:border-brand-orange focus:outline-none" onchange="this.form.submit()">
            <option value="">All sections</option>
            @foreach ($sections as $s)
                <option value="{{ $s->id }}" @selected((string) $section === (string) $s->id)>{{ $s->name }}</option>
            @endforeach
            <option value="none" @selected($section === 'none')>No section</option>
        </select>
        <button type="submit" class="rounded-lg bg-brand-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-orange cursor-pointer">Search</button>
        @if ($search || $section)
            <a href="{{ route('admin.wholesale-products.index') }}" class="px-2 text-sm font-medium text-brand-navy/50 hover:text-brand-orange">Reset</a>
        @endif
    </form>

    <div class="mt-4 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-brand-navy/5">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand-navy/[0.03] text-xs uppercase tracking-wide text-brand-navy/60">
                <tr>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Product</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Section</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Pack</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Price / unit</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Status</th>
                    <th class="whitespace-nowrap px-4 py-3 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-brand-navy/5">
                @forelse ($products as $p)
                    <tr class="transition hover:bg-brand-navy/[0.02]">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-brand-navy/[0.04] ring-1 ring-brand-navy/5">
                                    @if ($p->image)
                                        <img src="{{ image_url($p->image) }}" alt="" class="h-full w-full object-contain">
                                    @else
                                        <i class="fa-regular fa-image text-brand-navy/30"></i>
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.wholesale-products.edit', $p) }}" class="block max-w-[320px] truncate font-semibold text-brand-navy hover:text-brand-orange">{{ $p->name }}</a>
                                    <span class="block text-xs text-brand-navy/50">{{ $p->brand ?: '—' }}@if ($p->sku) · SKU {{ $p->sku }}@endif</span>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-brand-navy/70">{{ $p->section?->name ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-brand-navy/70">
                            {{ $p->case_qty }} {{ $p->sales_unit }} / case
                            @if ($p->size)<br><span class="text-brand-navy/45">Size {{ $p->size }}</span>@endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="font-semibold text-brand-navy">৳ {{ number_format((float) $p->price, 2) }}</span>
                            <span class="block text-xs text-brand-navy/45">Case ৳ {{ number_format($p->case_price, 2) }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($p->is_active)
                                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">Visible</span>
                            @else
                                <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-500">Hidden</span>
                            @endif
                            @unless ($p->in_stock)
                                <span class="ml-1 rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-600">Out of stock</span>
                            @endunless
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('wholesale.products.show', $p) }}" target="_blank" title="View on website"
                                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-navy/5 text-brand-navy transition hover:bg-brand-orange hover:text-white">
                                    <i class="fa-regular fa-eye text-xs"></i>
                                </a>
                                <a href="{{ route('admin.wholesale-products.edit', $p) }}" title="Edit"
                                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 transition hover:bg-blue-600 hover:text-white">
                                    <i class="fa-solid fa-pen text-xs"></i>
                                </a>
                                <form action="{{ route('admin.wholesale-products.destroy', $p) }}" method="POST" onsubmit="return confirm('Delete this wholesale product? This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Delete" class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-500 transition hover:bg-red-500 hover:text-white cursor-pointer">
                                        <i class="fa-regular fa-trash-can text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-14 text-center">
                            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand-navy/5 text-brand-navy/30"><i class="fa-solid fa-box-open text-xl"></i></span>
                            <p class="mt-3 text-sm font-semibold text-brand-navy/60">No wholesale products {{ $search || $section ? 'match these filters' : 'yet' }}.</p>
                            <a href="{{ route('admin.wholesale-products.create') }}" class="mt-3 inline-flex items-center gap-2 rounded-lg bg-brand-orange px-4 py-2 text-xs font-semibold text-white hover:bg-brand-navy">
                                <i class="fa-solid fa-plus"></i> Add the first product
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">{{ $products->links() }}</div>
</x-admin-layout>
