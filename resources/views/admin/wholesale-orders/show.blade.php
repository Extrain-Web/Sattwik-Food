<x-admin-layout title="Wholesale Order {{ $order->order_number }} - Sattwik Foods Admin">
    <a href="{{ route('admin.wholesale-orders.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 transition hover:text-brand-orange">
        <i class="fa-solid fa-arrow-left"></i> Back to Wholesale Orders
    </a>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="font-serif text-2xl font-bold">Order <span class="font-mono">{{ $order->order_number }}</span></h1>
            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $order->status_badge }}">{{ $order->status_label }}</span>
        </div>
        <p class="text-sm text-brand-navy/50">Placed {{ $order->created_at->format('d M Y, h:i A') }} <span class="text-brand-navy/35">({{ $order->created_at->diffForHumans() }})</span></p>
    </div>

    <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_340px]">
        <div class="space-y-5">
            <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-brand-navy/5">
                <table class="w-full text-left text-sm">
                    <thead class="bg-brand-navy/[0.03] text-xs uppercase tracking-wide text-brand-navy/60">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Product</th>
                            <th class="whitespace-nowrap px-4 py-3 font-semibold">Cases</th>
                            <th class="whitespace-nowrap px-4 py-3 font-semibold">Units</th>
                            <th class="whitespace-nowrap px-4 py-3 font-semibold">Unit price</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right font-semibold">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-navy/5">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-brand-navy/[0.04]">
                                            @if ($item->product?->image)
                                                <img src="{{ image_url($item->product->image) }}" alt="" class="h-full w-full object-contain">
                                            @else
                                                <i class="fa-regular fa-image text-brand-navy/30"></i>
                                            @endif
                                        </span>
                                        <div class="min-w-0">
                                            <span class="block font-semibold text-brand-navy">{{ $item->product_name }}</span>
                                            <span class="block text-xs text-brand-navy/50">@if ($item->sku)SKU {{ $item->sku }} · @endif{{ $item->case_qty }} {{ $item->sales_unit }}/case @if ($item->size)· {{ $item->size }}@endif</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold">{{ $item->cases }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-brand-navy/70">{{ number_format($item->units) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-brand-navy/70">৳ {{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-brand-navy">৳ {{ number_format((float) $item->subtotal, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-brand-navy/10 bg-brand-navy/[0.02]">
                        <tr>
                            <td class="px-4 py-3 font-bold text-brand-navy">Total</td>
                            <td class="px-4 py-3 font-bold">{{ $order->total_cases }}</td>
                            <td class="px-4 py-3 font-bold">{{ number_format($order->total_units) }}</td>
                            <td></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-base font-bold text-brand-orange">৳ {{ number_format((float) $order->total, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if ($order->note)
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-brand-navy/5">
                    <h2 class="text-sm font-bold text-brand-navy">Customer note</h2>
                    <div class="mt-3 whitespace-pre-line rounded-lg bg-brand-navy/[0.03] p-4 text-sm text-brand-navy/80">{{ $order->note }}</div>
                </div>
            @endif
        </div>

        <div class="space-y-5">
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-brand-navy/5">
                <h2 class="text-sm font-bold text-brand-navy">Customer</h2>
                <dl class="mt-3 space-y-2.5 text-sm">
                    <div><dt class="text-[11px] font-semibold uppercase tracking-wide text-brand-navy/40">Name</dt><dd class="font-medium">{{ $order->name }}</dd></div>
                    <div><dt class="text-[11px] font-semibold uppercase tracking-wide text-brand-navy/40">Company</dt><dd class="font-medium">{{ $order->company_name }}</dd></div>
                    <div><dt class="text-[11px] font-semibold uppercase tracking-wide text-brand-navy/40">Phone</dt><dd class="font-medium">{{ $order->phone }}</dd></div>
                    @if ($order->email)<div><dt class="text-[11px] font-semibold uppercase tracking-wide text-brand-navy/40">Email</dt><dd class="break-words font-medium">{{ $order->email }}</dd></div>@endif
                    <div><dt class="text-[11px] font-semibold uppercase tracking-wide text-brand-navy/40">Delivery address</dt><dd class="whitespace-pre-line font-medium">{{ $order->address }}@if ($order->city), {{ $order->city }}@endif</dd></div>
                </dl>
            </div>

            <form action="{{ route('admin.wholesale-orders.update', $order) }}" method="POST" class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-brand-navy/5">
                @csrf
                @method('PATCH')
                <h2 class="text-sm font-bold text-brand-navy">Update order</h2>
                @if ($errors->any())
                    <p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-600">{{ $errors->first() }}</p>
                @endif
                <label for="wo-status" class="mt-4 block text-xs font-semibold text-brand-navy/60">Status</label>
                <select id="wo-status" name="status" class="mt-1.5 w-full rounded-lg border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">
                    @foreach (\App\Models\WholesaleOrder::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <label for="wo-note" class="mt-4 block text-xs font-semibold text-brand-navy/60">Internal note (optional)</label>
                <textarea id="wo-note" name="admin_note" rows="3" maxlength="2000" placeholder="e.g. Advance received, delivery on Sunday"
                    class="mt-1.5 w-full rounded-lg border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">{{ old('admin_note', $order->admin_note) }}</textarea>
                <button type="submit" class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg bg-brand-navy px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-orange cursor-pointer">
                    <i class="fa-solid fa-floppy-disk text-xs"></i> Save
                </button>
                <p class="mt-2 text-[11px] text-brand-navy/40">The customer sees the status in "My wholesale orders".</p>
            </form>

            <form action="{{ route('admin.wholesale-orders.destroy', $order) }}" method="POST" onsubmit="return confirm('Delete this wholesale order permanently? This cannot be undone.');"
                class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-red-100">
                @csrf
                @method('DELETE')
                <h2 class="text-sm font-bold text-red-600">Delete order</h2>
                <button type="submit" class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-500 hover:text-white cursor-pointer">
                    <i class="fa-regular fa-trash-can text-xs"></i> Delete
                </button>
            </form>
        </div>
    </div>
</x-admin-layout>
