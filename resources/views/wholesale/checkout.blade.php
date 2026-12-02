<x-layout title="Wholesale Checkout - Sattwik Foods">
    @php
        $inputClass = 'w-full rounded-[10px] border border-gray-200 bg-white px-4 py-3 text-sm text-gray-800 placeholder-gray-400 transition focus:border-[var(--color-primary)] focus:outline-none focus:ring-4 focus:ring-[rgba(var(--color-primary-rgb),0.10)]';
        $labelClass = 'mb-1.5 block text-[13px] font-semibold text-gray-700';
    @endphp

    <div class="relative isolate"
        style="background:radial-gradient(60% 50% at 90% -5%, rgba(250, 204, 21, 0.06), transparent 70%),linear-gradient(180deg, #FFFFFF 0%, #FFFEF9 55%, #FFFCF2 100%)">
        <div class="shell-c pt-5">
            <nav class="flex items-center gap-2 text-xs text-gray-400">
                <a href="{{ route('wholesale') }}" wire:navigate class="hover:text-[var(--color-primary)]">Wholesale</a>
                <span>/</span>
                <a href="{{ route('wholesale.cart') }}" wire:navigate class="hover:text-[var(--color-primary)]">Cart</a>
                <span>/</span>
                <span class="text-gray-600">Checkout</span>
            </nav>
            @include('wholesale._bar', ['wsHideErrors' => true])
        </div>

        <section class="shell-c py-6 sm:py-8">
            <div class="mb-5 flex items-center gap-2.5">
                <span class="h-5 w-[3px] rounded-full" style="background: var(--color-primary)"></span>
                <h1 class="text-2xl font-extrabold tracking-tight text-gray-900">Wholesale checkout</h1>
            </div>

            <form action="{{ route('wholesale.checkout.store') }}" method="POST" class="grid gap-5 lg:grid-cols-[1fr_360px] lg:items-start">
                @csrf
                <div class="rounded-[18px] bg-white p-5 ring-1 ring-gray-100 sm:p-7">
                    @if ($errors->any())
                        <div class="mb-5 rounded-[12px] border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
                            <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <p class="mb-4 flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.18em] text-gray-400"><i class="fa-solid fa-truck text-[var(--color-primary)]"></i> Delivery details</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="wc-name" class="{{ $labelClass }}">Contact name <span class="text-red-500">*</span></label>
                            <input id="wc-name" type="text" name="name" value="{{ old('name', $prefill['name']) }}" required maxlength="120" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="wc-company" class="{{ $labelClass }}">Company / shop name <span class="text-red-500">*</span></label>
                            <input id="wc-company" type="text" name="company_name" value="{{ old('company_name', $prefill['company_name']) }}" required maxlength="150" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="wc-phone" class="{{ $labelClass }}">Phone <span class="text-red-500">*</span></label>
                            <input id="wc-phone" type="tel" name="phone" value="{{ old('phone', $prefill['phone']) }}" required maxlength="20" placeholder="01XXXXXXXXX" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="wc-email" class="{{ $labelClass }}">Email</label>
                            <input id="wc-email" type="email" name="email" value="{{ old('email', $prefill['email']) }}" maxlength="150" class="{{ $inputClass }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="wc-address" class="{{ $labelClass }}">Delivery address <span class="text-red-500">*</span></label>
                            <textarea id="wc-address" name="address" rows="2" required maxlength="500" placeholder="House, road, area" class="{{ $inputClass }} resize-y">{{ old('address', $prefill['address']) }}</textarea>
                        </div>
                        <div>
                            <label for="wc-city" class="{{ $labelClass }}">City / district</label>
                            <input id="wc-city" type="text" name="city" value="{{ old('city', $prefill['city']) }}" maxlength="100" placeholder="e.g. Dhaka" class="{{ $inputClass }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="wc-note" class="{{ $labelClass }}">Note for our team</label>
                            <textarea id="wc-note" name="note" rows="3" maxlength="2000" placeholder="Delivery time, payment preference, anything else…" class="{{ $inputClass }} resize-y">{{ old('note') }}</textarea>
                        </div>
                    </div>

                    <div class="mt-6 flex items-start gap-3 rounded-[12px] bg-[var(--color-primary-lightest)] p-4 text-sm text-gray-600">
                        <i class="fa-solid fa-circle-info mt-0.5 text-[var(--color-primary)]"></i>
                        <span>No online payment is taken now. After you place the order our wholesale team will call you to confirm stock, delivery charge and payment.</span>
                    </div>
                </div>

                <aside class="rounded-[18px] bg-white p-5 ring-1 ring-gray-100 lg:sticky lg:top-28">
                    <h2 class="text-base font-bold text-gray-900">Your order</h2>
                    <ul class="mt-4 max-h-80 space-y-3 overflow-y-auto pr-1">
                        @foreach ($lines as $line)
                            <li class="flex gap-3 text-sm">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-[10px] bg-[#fafafa] ring-1 ring-gray-100">
                                    @if ($line->product->image)<img src="{{ image_url($line->product->image) }}" alt="" class="h-full w-full object-contain p-1">@endif
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="line-clamp-2 font-semibold text-gray-800">{{ $line->product->name }}</span>
                                    <span class="text-xs text-gray-500">{{ $line->cases }} cases · {{ number_format($line->units) }} {{ $line->product->sales_unit }}</span>
                                </span>
                                <span class="whitespace-nowrap font-semibold">৳{{ number_format($line->subtotal, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="mt-4 space-y-2 border-t border-gray-100 pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-gray-500">Total cases</dt><dd class="font-semibold">{{ $totals['cases'] }}</dd></div>
                        <div class="flex justify-between"><dt class="text-gray-500">Total units</dt><dd class="font-semibold">{{ number_format($totals['units']) }}</dd></div>
                        <div class="flex justify-between pt-1 text-base"><dt class="font-bold text-gray-900">Total</dt><dd class="font-extrabold text-[var(--color-primary)]">৳{{ number_format($totals['total'], 2) }}</dd></div>
                    </dl>
                    <button type="submit" class="cta-primary mt-5 w-full cursor-pointer justify-center"><i class="fa-solid fa-check"></i> Place wholesale order</button>
                    <a href="{{ route('wholesale.cart') }}" wire:navigate class="mt-3 block text-center text-xs font-semibold text-gray-400 hover:text-gray-600">Edit cart</a>
                </aside>
            </form>
        </section>
    </div>
</x-layout>
