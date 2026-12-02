<x-layout title="Wholesale Order {{ $order->order_number }} - Sattwik Foods">
    <div class="relative isolate"
        style="background:radial-gradient(60% 50% at 90% -5%, rgba(250, 204, 21, 0.06), transparent 70%),linear-gradient(180deg, #FFFFFF 0%, #FFFEF9 55%, #FFFCF2 100%)">
        <div class="shell-c pt-5">
            <nav class="flex items-center gap-2 text-xs text-gray-400">
                <a href="{{ route('wholesale') }}" wire:navigate class="hover:text-[var(--color-primary)]">Wholesale</a>
                <span>/</span>
                <a href="{{ route('wholesale.orders') }}" wire:navigate class="hover:text-[var(--color-primary)]">My orders</a>
                <span>/</span>
                <span class="text-gray-600">{{ $order->order_number }}</span>
            </nav>
            @include('wholesale._bar')
        </div>

        <section class="shell-c py-6 sm:py-8">
            @if (session('wholesale_placed'))
                <div class="mb-6 rounded-[20px] bg-white p-7 text-center ring-1 ring-emerald-100 sm:p-9">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"><i class="fa-solid fa-circle-check text-3xl"></i></span>
                    <h1 class="mt-4 text-2xl font-bold text-gray-900">Order placed — thank you!</h1>
                    <p class="mx-auto mt-2 max-w-md text-sm text-gray-500">Your order number is <b class="font-mono text-gray-900">{{ $order->order_number }}</b>. Our wholesale team will call you soon to confirm delivery and payment.</p>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-2xl font-extrabold tracking-tight text-gray-900">Order <span class="font-mono">{{ $order->order_number }}</span></h2>
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $order->status_badge }}">{{ $order->status_label }}</span>
                </div>
                <p class="text-sm text-gray-500">Placed {{ $order->created_at->format('d M Y, h:i A') }}</p>
            </div>

            <div class="mt-5 grid gap-5 lg:grid-cols-[1fr_320px] lg:items-start">
                <div class="overflow-x-auto rounded-[18px] bg-white ring-1 ring-gray-100">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Product</th>
                                <th class="whitespace-nowrap px-5 py-3 font-semibold">Cases</th>
                                <th class="whitespace-nowrap px-5 py-3 font-semibold">Units</th>
                                <th class="whitespace-nowrap px-5 py-3 text-right font-semibold">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-5 py-3.5">
                                        <span class="block font-semibold text-gray-900">{{ $item->product_name }}</span>
                                        <span class="text-xs text-gray-500">@if ($item->sku)SKU {{ $item->sku }} · @endif৳{{ number_format((float) $item->unit_price, 2) }}/{{ $item->sales_unit }} · {{ $item->case_qty }}/case</span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 font-semibold">{{ $item->cases }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-gray-500">{{ number_format($item->units) }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold">৳{{ number_format((float) $item->subtotal, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-gray-100">
                            <tr>
                                <td class="px-5 py-3.5 font-bold">Total</td>
                                <td class="px-5 py-3.5 font-bold">{{ $order->total_cases }}</td>
                                <td class="px-5 py-3.5 font-bold">{{ number_format($order->total_units) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right text-base font-extrabold text-[var(--color-primary)]">৳{{ number_format((float) $order->total, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <aside class="rounded-[18px] bg-white p-5 text-sm ring-1 ring-gray-100">
                    <h3 class="font-bold text-gray-900">Delivery details</h3>
                    <p class="mt-3 font-semibold text-gray-800">{{ $order->name }}</p>
                    <p class="text-gray-500">{{ $order->company_name }}</p>
                    <p class="mt-2 text-gray-600">{{ $order->phone }}@if ($order->email)<br>{{ $order->email }}@endif</p>
                    <p class="mt-2 whitespace-pre-line text-gray-600">{{ $order->address }}@if ($order->city), {{ $order->city }}@endif</p>
                    @if ($order->note)
                        <p class="mt-3 rounded-[10px] bg-gray-50 p-3 text-xs text-gray-500">{{ $order->note }}</p>
                    @endif
                    <a href="{{ route('wholesale') }}" wire:navigate class="cta-primary mt-5 w-full justify-center">Continue shopping</a>
                </aside>
            </div>
        </section>
    </div>
</x-layout>
