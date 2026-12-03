<x-admin-layout title="Create Order - Sattwik Foods Admin">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="font-serif text-2xl font-bold">Create Order</h1>
            <p class="mt-0.5 text-sm text-brand-navy/60">Place an order by hand — for phone, WhatsApp or walk-in customers.</p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="text-sm font-medium text-brand-navy/60 hover:text-brand-orange">
            <i class="fa-solid fa-arrow-left text-xs"></i> Back to orders
        </a>
    </div>

    @if ($errors->any())
        <div class="mt-4 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        // [id => [name, price, stock, variants]] for the line-item picker
        $productData = $products->mapWithKeys(fn ($p) => [$p->id => [
            'name' => $p->name,
            'price' => (float) $p->price,
            'stock' => (int) $p->stock,
            'variants' => $p->variants->map(fn ($v) => [
                'id' => $v->id,
                'label' => implode(' / ', array_filter(array_map('strval', (array) $v->attributes), 'strlen')) ?: 'Variant #'.$v->id,
                'price' => (float) $v->current_price > 0 ? (float) $v->current_price : (float) $p->price,
                'stock' => (int) $v->stock,
                'active' => (bool) $v->is_active,
                'attributes' => (object) ($v->attributes ?: []),
            ])->values()->all(),
        ]])->all();
    @endphp

    <form action="{{ route('admin.orders.store') }}" method="POST"
        x-data="adminManualOrder(@js($productData), {{ $areas['inside']['fee'] }}, {{ $areas['outside']['fee'] }}, @js(array_values(old('items', []))), @js(old('city', '')), @js($freeThreshold), @js(old('discount')), @js(old('shipping_fee')))"
        class="mt-4 grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_340px]">
        @csrf

        @if (old('abandoned_checkout_id'))
            <input type="hidden" name="abandoned_checkout_id" value="{{ (int) old('abandoned_checkout_id') }}">
            <div class="xl:col-span-2 rounded border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm text-amber-800">
                <i class="fa-solid fa-cart-arrow-down mr-1"></i>
                Filled in from incomplete order #{{ (int) old('abandoned_checkout_id') }} — check the details, then create the order. The lead will be marked <b>Recovered</b>.
            </div>
        @endif

        <div class="space-y-4">
            {{-- Items --}}
            <div class="rounded border border-brand-navy/10 bg-white p-4">
                <h2 class="mb-3 border-l-4 border-brand-orange pl-3 text-base font-bold">Products</h2>

                <template x-for="(line, index) in lines" :key="index">
                    <div class="mb-2 grid gap-2 sm:grid-cols-[1fr_110px_110px_40px]">
                        <div>
                            <select :name="`items[${index}][product_id]`" x-model="line.product_id" @change="line.options = {}; line.variant_id = ''" required
                                class="w-full rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">
                                <option value="">Select product</option>
                                @foreach ($products as $product)
                                    @php $activeVariants = $product->variants->where('is_active', true); @endphp
                                    @if ($product->variants->isNotEmpty())
                                        @php $prices = $activeVariants->map(fn ($v) => (float) $v->current_price > 0 ? (float) $v->current_price : (float) $product->price); @endphp
                                        <option value="{{ $product->id }}">{{ $product->name }} — {{ $prices->isEmpty() ? 'no active variants' : '৳'.money($prices->min()).($prices->min() != $prices->max() ? '–৳'.money($prices->max()) : '') }} ({{ $product->available_stock }} in stock, {{ $activeVariants->count() }} variants)</option>
                                    @else
                                        <option value="{{ $product->id }}">{{ $product->name }} — ৳{{ money($product->price) }} ({{ $product->stock }} in stock)</option>
                                    @endif
                                @endforeach
                            </select>
                            {{-- A product with variants: pick the size / colour (required). --}}
                            <template x-if="products[line.product_id] && products[line.product_id].variants.length">
                                <select :name="`items[${index}][variant_id]`" x-model="line.variant_id" required
                                    class="mt-2 w-full rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">
                                    <option value="">Select size / colour *</option>
                                    <template x-for="v in variantsOf(line)" :key="v.id">
                                        <option :value="String(v.id)" :selected="String(v.id) === String(line.variant_id)" :disabled="v.stock <= 0" x-text="variantLabel(v)"></option>
                                    </template>
                                </select>
                            </template>
                            {{-- Options carried over (e.g. size/colour from an incomplete order). --}}
                            <template x-for="(value, key) in (line.options || {})" :key="key">
                                <input type="hidden" :name="`items[${index}][options][${key}]`" :value="value">
                            </template>
                            <p class="mt-1 text-xs text-brand-navy/60" x-show="optionText(line) && !variantsOf(line).length" x-text="optionText(line)"></p>
                        </div>

                        <input type="number" :name="`items[${index}][quantity]`" x-model.number="line.quantity" min="1" required placeholder="Qty"
                            class="rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">

                        <div class="flex items-center justify-end rounded border border-brand-navy/10 bg-brand-navy/[0.02] px-3 text-sm font-semibold"
                            x-text="'৳' + money(lineTotal(line))"></div>

                        <button type="button" @click="removeLine(index)" x-show="lines.length > 1"
                            class="flex items-center justify-center rounded border border-brand-navy/10 text-red-500 transition hover:bg-red-50">
                            <i class="fa-solid fa-trash text-xs"></i>
                        </button>
                    </div>
                </template>

                <button type="button" @click="addLine()"
                    class="mt-1 flex items-center gap-2 rounded border border-brand-orange px-4 py-2 text-sm font-semibold text-brand-orange transition hover:bg-brand-orange hover:text-white">
                    <i class="fa-solid fa-plus text-xs"></i> Add product
                </button>
            </div>

            {{-- Customer --}}
            <div class="rounded border border-brand-navy/10 bg-white p-4">
                <h2 class="mb-3 border-l-4 border-brand-orange pl-3 text-base font-bold">Customer</h2>

                <div class="grid gap-2 sm:grid-cols-2">
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Full name *"
                        class="rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">
                    <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="Phone *"
                        class="rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="Email (optional)"
                        class="rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none sm:col-span-2">
                    <input type="text" name="address" value="{{ old('address') }}" required placeholder="Address *"
                        class="rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none sm:col-span-2">

                    <select name="city" x-model="district" required
                        class="rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">
                        <option value="">Select district *</option>
                        @foreach ($districts as $district)
                            <option value="{{ $district }}" @selected(old('city') === $district)>{{ $district }}</option>
                        @endforeach
                    </select>

                    <div class="flex items-center rounded border border-brand-navy/10 bg-brand-navy/[0.02] px-3 text-sm text-brand-navy/70">
                        <span x-text="district === 'Dhaka' ? '{{ $areas['inside']['label'] }}' : '{{ $areas['outside']['label'] }}'"></span>
                    </div>

                    <input type="text" name="thana" value="{{ old('thana') }}" placeholder="Thana / Upazila (optional)"
                        class="rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">
                    <input type="text" name="area" value="{{ old('area') }}" placeholder="Area (optional)"
                        class="rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">

                    <textarea name="notes" rows="2" placeholder="Order note (optional)"
                        class="rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none sm:col-span-2">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Summary --}}
        <div class="space-y-4">
            <div class="rounded border border-brand-navy/10 bg-white p-4">
                <h2 class="mb-3 border-l-4 border-brand-orange pl-3 text-base font-bold">Payment &amp; Status</h2>

                <div class="space-y-2">
                    <div>
                        <label class="text-xs font-medium text-brand-navy/60">Payment method</label>
                        <select name="payment_method" class="mt-1 w-full rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">
                            <option value="cod" @selected(old('payment_method', 'cod') === 'cod')>Cash on Delivery</option>
                            <option value="manual" @selected(old('payment_method') === 'manual')>Manual / Bank transfer</option>
                            <option value="piprapay" @selected(old('payment_method') === 'piprapay')>PipraPay</option>
                            @foreach (\App\Support\PaymentMethods::MANUAL as $pm)
                                <option value="{{ $pm }}" @selected(old('payment_method') === $pm)>{{ \App\Support\PaymentMethods::label($pm) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="text-xs font-medium text-brand-navy/60">Payment status</label>
                        <select name="payment_status" class="mt-1 w-full rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">
                            <option value="unpaid" @selected(old('payment_status', 'unpaid') === 'unpaid')>Unpaid</option>
                            <option value="paid" @selected(old('payment_status') === 'paid')>Paid</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-xs font-medium text-brand-navy/60">Order status</label>
                        <select name="status" class="mt-1 w-full rounded border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">
                            @foreach (array_diff(\App\Http\Controllers\Admin\OrderController::STATUSES, ['returned']) as $status)
                                <option value="{{ $status }}" @selected(old('status', 'pending') === $status)>{{ ucfirst($status) }}{{ $status === 'cancelled' ? ' (no stock taken)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="rounded border border-brand-navy/10 bg-white p-4">
                <h2 class="mb-3 border-l-4 border-brand-orange pl-3 text-base font-bold">Totals</h2>

                <div class="space-y-2 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-brand-navy/60">Subtotal</span>
                        <span class="font-semibold" x-text="'৳' + money(subtotal)"></span>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <label class="text-brand-navy/60">Discount ৳</label>
                        <input type="number" name="discount" x-model.number="discount" min="0" step="1"
                            class="w-24 rounded border border-brand-navy/15 px-2 py-1 text-right text-sm focus:border-brand-orange focus:outline-none">
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <label class="text-brand-navy/60">Delivery ৳</label>
                        <input type="number" name="shipping_fee" x-model.number="shipping" @input="shippingTouched = true" min="0" step="1"
                            class="w-24 rounded border border-brand-navy/15 px-2 py-1 text-right text-sm focus:border-brand-orange focus:outline-none">
                    </div>

                    <div class="flex justify-between border-t border-brand-navy/10 pt-2 text-base font-bold">
                        <span>Total</span>
                        <span class="text-brand-orange" x-text="'৳' + money(total)"></span>
                    </div>
                </div>

                <button type="submit" class="mt-4 w-full rounded bg-brand-orange py-2.5 text-sm font-bold uppercase tracking-wide text-white transition hover:bg-brand-navy">
                    Create Order
                </button>
                <p class="mt-2 text-center text-xs text-brand-navy/50">Stock is reduced and a Telegram alert is sent.</p>
                @if ($freeThreshold)
                    <p class="mt-1 text-center text-xs text-brand-navy/50">Free delivery from ৳{{ money($freeThreshold) }}, as on the shop.</p>
                @endif
            </div>
        </div>
    </form>

    <script>
        // Builds on the shared manualOrder() (resources/js/app.js): restores the discount,
        // delivery charge and line options after a validation error, and applies the
        // shop's free-delivery threshold until the admin types a delivery charge.
        function adminManualOrder(products, insideFee, outsideFee, initialLines, initialDistrict, freeThreshold, oldDiscount, oldShipping) {
            const base = window.manualOrder(products, insideFee, outsideFee, initialLines, initialDistrict);
            const sourceLines = (initialLines || []).filter((l) => l && l.product_id);

            base.lines.forEach((line, i) => {
                const options = sourceLines[i] && sourceLines[i].options;
                line.options = options && typeof options === 'object' ? options : {};

                // Size / colour carried over (e.g. from an incomplete order): pre-pick that variant.
                const product = products[line.product_id];
                if (!line.variant_id && product && product.variants.length && Object.keys(line.options).length) {
                    const match = product.variants.find((v) => v.active
                        && Object.entries(line.options).every(([k, val]) => String((v.attributes || {})[k] ?? '') === String(val)));
                    line.variant_id = match ? String(match.id) : '';
                }
            });

            base.addLine = function () { this.lines.push({ product_id: '', variant_id: '', quantity: 1, options: {} }); };
            base.optionText = (line) => Object.entries(line.options || {}).map(([k, v]) => k + ': ' + v).join(', ');

            base.discount = Number(oldDiscount) || 0;
            base.shippingTouched = oldShipping !== null && oldShipping !== undefined && oldShipping !== '';
            if (base.shippingTouched) {
                base.shipping = Number(oldShipping) || 0;
            }

            base.autoShipping = function () {
                if (this.shippingTouched) {
                    return;
                }
                const free = freeThreshold && this.subtotal >= freeThreshold;
                this.shipping = free ? 0 : (this.district === 'Dhaka' ? insideFee : outsideFee);
            };

            base.init = function () {
                this.autoShipping();
                this.$watch('district', () => { this.shippingTouched = false; this.autoShipping(); });
                this.$watch('subtotal', () => this.autoShipping());
            };

            return base;
        }
    </script>
</x-admin-layout>
