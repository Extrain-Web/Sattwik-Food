<x-admin-layout title="Wholesale Sections - Sattwik Foods Admin">
    @php
        $input = 'w-full rounded-lg border border-brand-navy/15 bg-white px-3 py-2 text-sm focus:border-brand-orange focus:outline-none';
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold">Wholesale Sections</h1>
            <p class="mt-1 text-sm text-brand-navy/60">Groups shown on the wholesale page, top to bottom by order number (lowest first).</p>
        </div>
        <a href="{{ route('wholesale') }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-brand-navy/15 bg-white px-4 py-2 text-sm font-semibold text-brand-navy transition hover:border-brand-orange hover:text-brand-orange">
            <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i> View wholesale page
        </a>
    </div>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">{{ $errors->first() }}</div>
    @endif

    {{-- Add new --}}
    <form action="{{ route('admin.wholesale-sections.store') }}" method="POST" class="mt-6 rounded-xl bg-white p-5 shadow-sm ring-1 ring-brand-navy/5">
        @csrf
        <h2 class="text-sm font-bold text-brand-navy">Add a section</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-[1fr_140px_auto_auto] sm:items-center">
            <input type="text" name="name" required maxlength="100" placeholder="e.g. CeraVe, Skin Care, New Stock" class="{{ $input }}">
            <input type="number" name="sort_order" min="0" max="9999" placeholder="Order (auto)" class="{{ $input }}">
            <label class="flex items-center gap-2 text-sm text-brand-navy/70">
                <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-gray-300 text-brand-orange focus:ring-brand-orange"> Visible
            </label>
            <button type="submit" class="rounded-lg bg-brand-navy px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-orange cursor-pointer">
                <i class="fa-solid fa-plus mr-1 text-xs"></i> Add
            </button>
        </div>
    </form>

    {{-- List --}}
    <div class="mt-5 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-brand-navy/5">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand-navy/[0.03] text-xs uppercase tracking-wide text-brand-navy/60">
                <tr>
                    <th class="px-4 py-3 font-semibold">Section name</th>
                    <th class="w-28 px-4 py-3 font-semibold">Order</th>
                    <th class="w-28 px-4 py-3 font-semibold">Visible</th>
                    <th class="w-28 px-4 py-3 font-semibold">Products</th>
                    <th class="w-48 px-4 py-3 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-brand-navy/5">
                @forelse ($sections as $s)
                    <tr class="transition hover:bg-brand-navy/[0.02]">
                        <td class="px-4 py-3" colspan="3">
                            <form id="sec-{{ $s->id }}" action="{{ route('admin.wholesale-sections.update', $s) }}" method="POST" class="grid grid-cols-[1fr_112px_112px] items-center gap-0">
                                @csrf
                                @method('PUT')
                                <input type="text" name="name" value="{{ $s->name }}" required maxlength="100" class="{{ $input }} mr-4 max-w-sm">
                                <input type="number" name="sort_order" value="{{ $s->sort_order }}" min="0" max="9999" class="{{ $input }} w-20">
                                <label class="flex items-center gap-2 text-sm text-brand-navy/70">
                                    <input type="checkbox" name="is_active" value="1" @checked($s->is_active) class="h-4 w-4 rounded border-gray-300 text-brand-orange focus:ring-brand-orange">
                                    <span class="{{ $s->is_active ? 'text-emerald-600' : 'text-brand-navy/40' }}">{{ $s->is_active ? 'Yes' : 'Hidden' }}</span>
                                </label>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.wholesale-products.index', ['section' => $s->id]) }}" class="font-semibold text-brand-navy hover:text-brand-orange">{{ $s->products_count }}</a>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="submit" form="sec-{{ $s->id }}" class="rounded-lg bg-brand-navy/5 px-3 py-1.5 text-xs font-semibold text-brand-navy transition hover:bg-brand-orange hover:text-white cursor-pointer">
                                    <i class="fa-solid fa-floppy-disk mr-1"></i> Save
                                </button>
                                <form action="{{ route('admin.wholesale-sections.destroy', $s) }}" method="POST" onsubmit="return confirm('Delete the section &quot;{{ addslashes($s->name) }}&quot;? Its products are kept but will have no section.');">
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
                        <td colspan="5" class="px-4 py-14 text-center">
                            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand-navy/5 text-brand-navy/30"><i class="fa-solid fa-layer-group text-xl"></i></span>
                            <p class="mt-3 text-sm font-semibold text-brand-navy/60">No sections yet.</p>
                            <p class="mt-1 text-xs text-brand-navy/40">Add one above, then assign products to it.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
