<x-layout title="Wholesale Cart - Sattwik Foods">
    <div class="relative isolate"
        style="background:radial-gradient(60% 50% at 90% -5%, rgba(250, 204, 21, 0.06), transparent 70%),linear-gradient(180deg, #FFFFFF 0%, #FFFEF9 55%, #FFFCF2 100%)">
        <div class="shell-c pt-5">
            <nav class="flex items-center gap-2 text-xs text-gray-400">
                <a href="{{ route('wholesale') }}" wire:navigate class="hover:text-[var(--color-primary)]">Wholesale</a>
                <span>/</span>
                <span class="text-gray-600">Cart</span>
            </nav>
            @include('wholesale._bar')
        </div>

        <section class="shell-c py-6 sm:py-8">
            <div class="mb-5 flex items-center gap-2.5">
                <span class="h-5 w-[3px] rounded-full" style="background: var(--color-primary)"></span>
                <h1 class="text-2xl font-extrabold tracking-tight text-gray-900">Wholesale cart</h1>
            </div>

            @if ($lines->isEmpty())
                <div class="rounded-[20px] bg-white px-6 py-16 text-center ring-1 ring-gray-100">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[var(--color-primary-lightest)] text-[var(--color-primary)]"><i class="fa-solid fa-cart-shopping text-2xl"></i></span>
                    <h2 class="mt-4 text-lg font-bold text-gray-900">Your wholesale cart is empty</h2>
                    <p class="mt-1 text-sm text-gray-500">Add products by the case from the wholesale catalog.</p>
                    <a href="{{ route('wholesale') }}" wire:navigate class="cta-primary mt-5">Browse wholesale products <i class="fa-solid fa-arrow-right text-xs"></i></a>
                </div>
            @else
                <div class="grid gap-5 lg:grid-cols-[1fr_340px] lg:items-start">
                    <div class="space-y-3">
                        @foreach ($lines as $line)
                            @php $p = $line->product; @endphp
                            <div class="flex flex-col gap-4 rounded-[16px] bg-white p-4 ring-1 ring-gray-100 sm:flex-row sm:items-center">
                                <a href="{{ route('wholesale.products.show', $p) }}" wire:navigate class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-[12px] bg-[#fafafa] ring-1 ring-gray-100">
                                    @if ($p->image)<img src="{{ image_url($p->image) }}" alt="" class="h-full w-full object-contain p-1.5">@endif
                                </a>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('wholesale.products.show', $p) }}" wire:navigate class="line-clamp-2 text-sm font-semibold uppercase text-gray-900 hover:text-[var(--color-primary)]">{{ $p->name }}</a>
                                    <p class="mt-1 text-xs text-gray-500">@if ($p->sku)SKU {{ $p->sku }} · @endif{{ $p->case_qty }} {{ $p->sales_unit }}/case · ৳{{ number_format($line->unit_price, 2) }}/{{ $p->sales_unit }}</p>
                                    <p class="mt-1 text-xs text-gray-500">{{ $line->cases }} cases = <b class="text-gray-700">{{ number_format($line->units) }} {{ $p->sales_unit }}</b></p>
                                </div>
                                <div class="flex items-center justify-between gap-4 sm:justify-end">
                                    <form action="{{ route('wholesale.cart.update', $p) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="cases" value="{{ $line->cases }}" min="{{ $p->min_cases }}" max="9999" required aria-label="Cases"
                                            class="h-10 w-20 rounded-[10px] border border-gray-200 text-center text-sm font-bold focus:border-[var(--color-primary)] focus:outline-none" onchange="this.form.requestSubmit()">
                                        <span class="text-xs text-gray-400">cases</span>
                                    </form>
                                    <p class="w-28 text-right text-sm font-bold text-gray-900">৳{{ number_format($line->subtotal, 2) }}</p>
                                    <form action="{{ route('wholesale.cart.remove', $p) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Remove" aria-label="Remove" class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-full text-gray-400 transition hover:bg-red-50 hover:text-red-500">
                                            <i class="fa-regular fa-trash-can text-sm"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                        <a href="{{ route('wholesale') }}" wire:navigate class="inline-flex items-center gap-2 pt-2 text-sm font-semibold text-gray-500 hover:text-[var(--color-primary)]"><i class="fa-solid fa-arrow-left text-xs"></i> Continue adding products</a>
                    </div>

                    <aside class="rounded-[18px] bg-white p-5 ring-1 ring-gray-100 lg:sticky lg:top-28">
                        <h2 class="text-base font-bold text-gray-900">Order summary</h2>
                        <dl class="mt-4 space-y-2.5 text-sm">
                            <div class="flex justify-between"><dt class="text-gray-500">Products</dt><dd class="font-semibold">{{ $lines->count() }}</dd></div>
                            <div class="flex justify-between"><dt class="text-gray-500">Total cases</dt><dd class="font-semibold">{{ $totals['cases'] }}</dd></div>
                            <div class="flex justify-between"><dt class="text-gray-500">Total units</dt><dd class="font-semibold">{{ number_format($totals['units']) }}</dd></div>
                            <div class="flex justify-between border-t border-gray-100 pt-3 text-base"><dt class="font-bold text-gray-900">Total</dt><dd class="font-extrabold text-[var(--color-primary)]">৳{{ number_format($totals['total'], 2) }}</dd></div>
                        </dl>
                        <p class="mt-2 text-xs text-gray-400">Delivery charge, if any, will be confirmed by our team.</p>
                        <a href="{{ route('wholesale.checkout') }}" wire:navigate class="cta-primary mt-5 w-full justify-center">Proceed to checkout <i class="fa-solid fa-arrow-right text-xs"></i></a>
                    </aside>
                </div>
            @endif
        </section>
    </div>
</x-layout>
