<x-layout title="My Wholesale Orders - Sattwik Foods">
    <div class="relative isolate"
        style="background:radial-gradient(60% 50% at 90% -5%, rgba(250, 204, 21, 0.06), transparent 70%),linear-gradient(180deg, #FFFFFF 0%, #FFFEF9 55%, #FFFCF2 100%)">
        <div class="shell-c pt-5">
            <nav class="flex items-center gap-2 text-xs text-gray-400">
                <a href="{{ route('wholesale') }}" wire:navigate class="hover:text-[var(--color-primary)]">Wholesale</a>
                <span>/</span>
                <span class="text-gray-600">My orders</span>
            </nav>
            @include('wholesale._bar')
        </div>

        <section class="shell-c py-6 sm:py-8">
            <div class="mb-5 flex items-center gap-2.5">
                <span class="h-5 w-[3px] rounded-full" style="background: var(--color-primary)"></span>
                <h1 class="text-2xl font-extrabold tracking-tight text-gray-900">My wholesale orders</h1>
            </div>

            @if ($orders->isEmpty())
                <div class="rounded-[20px] bg-white px-6 py-16 text-center ring-1 ring-gray-100">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[var(--color-primary-lightest)] text-[var(--color-primary)]"><i class="fa-solid fa-receipt text-2xl"></i></span>
                    <h2 class="mt-4 text-lg font-bold text-gray-900">No wholesale orders yet</h2>
                    <a href="{{ route('wholesale') }}" wire:navigate class="cta-primary mt-5">Start ordering <i class="fa-solid fa-arrow-right text-xs"></i></a>
                </div>
            @else
                <div class="overflow-x-auto rounded-[18px] bg-white ring-1 ring-gray-100">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Order</th>
                                <th class="px-5 py-3 font-semibold">Date</th>
                                <th class="px-5 py-3 font-semibold">Items</th>
                                <th class="px-5 py-3 font-semibold">Total</th>
                                <th class="px-5 py-3 font-semibold">Status</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($orders as $o)
                                <tr class="transition hover:bg-gray-50/60">
                                    <td class="whitespace-nowrap px-5 py-3.5 font-mono font-semibold text-gray-900">{{ $o->order_number }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-gray-500">{{ $o->created_at->format('d M Y') }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-gray-500">{{ $o->items_count }} {{ \Illuminate\Support\Str::plural('product', $o->items_count) }} · {{ $o->total_cases }} cases</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 font-bold text-gray-900">৳{{ number_format((float) $o->total, 2) }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $o->status_badge }}">{{ $o->status_label }}</span></td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right"><a href="{{ route('wholesale.orders.show', $o) }}" wire:navigate class="text-sm font-semibold text-[var(--color-primary)] hover:underline">View</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-5">{{ $orders->links() }}</div>
            @endif
        </section>
    </div>
</x-layout>
