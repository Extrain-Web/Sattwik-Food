<x-admin-layout title="Edit Order {{ $order->order_number }} - Sattwik Foods Admin">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-200">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="font-serif text-2xl font-bold text-gray-900">Edit Order {{ $order->order_number }}</h1>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider
                    @if ($order->status === 'delivered') bg-emerald-100 text-emerald-800
                    @elseif ($order->status === 'cancelled') bg-rose-100 text-rose-800
                    @elseif ($order->status === 'returned') bg-rose-200 text-rose-900
                    @elseif ($order->status === 'shipped') bg-blue-100 text-blue-800
                    @elseif ($order->status === 'processing') bg-amber-100 text-amber-800
                    @else bg-gray-100 text-gray-800 @endif">
                    {{ $order->status_label }}
                </span>
            </div>
            <p class="mt-1 text-xs text-brand-navy/60">Modify customer info, order items, quantities, pricing or order status.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-xs hover:bg-gray-50 transition">
                <i class="fa-solid fa-arrow-left text-xs"></i> Back to Order Details
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-600">
            <div class="flex items-center gap-2 font-bold mb-1">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>Please correct the errors below:</span>
            </div>
            <ul class="list-inside list-disc text-xs space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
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

        // Existing lines carry their item id, stored price and options: saving without
        // touching a line keeps it exactly as ordered (even if the product is now
        // inactive or deleted). Only a changed product is re-priced.
        $lineFor = fn ($item, $productId = null, $quantity = null, $variantId = null) => [
            'id' => $item->id,
            'product_id' => (string) ($productId ?? $item->product_id ?? ''),
            'original_product_id' => (string) ($item->product_id ?? ''),
            'variant_id' => (string) ($variantId ?? $itemVariants[$item->id] ?? ''),
            'original_variant_id' => (string) ($itemVariants[$item->id] ?? ''),
            'name' => $item->product_name,
            'price' => (float) $item->price,
            'options' => $item->options ?: (object) [],
            'quantity' => (int) ($quantity ?? $item->quantity),
        ];

        $existingLines = old('items')
            ? collect(old('items'))->map(function ($line) use ($order, $lineFor, $itemVariants) {
                $item = $order->items->firstWhere('id', (int) ($line['id'] ?? 0));

                return $item
                    ? $lineFor($item, $line['product_id'] ?? null, $line['quantity'] ?? null, $line['variant_id'] ?? null)
                    : ['id' => null, 'product_id' => (string) ($line['product_id'] ?? ''), 'original_product_id' => '', 'variant_id' => (string) ($line['variant_id'] ?? ''), 'original_variant_id' => '', 'name' => '', 'price' => 0, 'options' => (object) [], 'quantity' => (int) ($line['quantity'] ?? 1)];
            })->values()->all()
            : $order->items->map(fn ($item) => $lineFor($item))->values()->all();
    @endphp

    <div x-data="editOrder(
        @js($productData),
        @js($existingLines),
        {{ $areas['inside']['fee'] }},
        {{ $areas['outside']['fee'] }},
        @js(old('city', $order->city)),
        {{ (float) old('discount', $order->discount) }},
        @js(old('shipping_fee', (float) $order->shipping_fee)),
        @js($freeThreshold)
    )">
        <form id="edit-order-form" action="{{ route('admin.orders.update', $order) }}" method="POST"
            class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
            @csrf
            @method('PUT')

            <div class="space-y-6">
                {{-- Order Items --}}
                <div class="rounded-xl border border-brand-navy/10 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-4 pb-2 border-b border-gray-100">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-boxes-stacked text-brand-orange text-sm"></i>
                            <h2 class="font-serif text-base font-bold text-gray-900">Ordered Products</h2>
                        </div>
                        <span class="text-xs text-gray-500" x-text="lines.length + ' item(s)'"></span>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(line, index) in lines" :key="index">
                            <div class="p-3 rounded-lg border border-gray-100 bg-gray-50/60 grid gap-2.5 sm:grid-cols-[1fr_110px_110px_42px] items-center">
                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-500 mb-1">Select Product *</label>
                                    <input type="hidden" :name="`items[${index}][id]`" :value="line.id || ''">
                                    {{-- A line whose product was deleted: keep it as ordered (by item id). --}}
                                    <template x-if="line.id && !line.original_product_id">
                                        <div class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs text-gray-700">
                                            <span x-text="line.name"></span> <span class="text-rose-500">(product deleted)</span>
                                        </div>
                                    </template>
                                    <template x-if="!(line.id && !line.original_product_id)">
                                        <select :name="`items[${index}][product_id]`" x-model="line.product_id" @change="line.variant_id = ''" required
                                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">
                                            <option value="">Select a product</option>
                                            @foreach ($products as $product)
                                                <option value="{{ $product->id }}">
                                                    @if ($product->variants->isNotEmpty())
                                                        {{ $product->name }} — {{ $product->variants->where('is_active', true)->count() }} variants ({{ $product->available_stock }} in stock){{ $product->is_active ? '' : ' — inactive' }}
                                                    @else
                                                        {{ $product->name }} — ৳{{ money($product->price) }} ({{ $product->stock }} in stock){{ $product->is_active ? '' : ' — inactive' }}
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </template>
                                    {{-- A product with variants: pick the size / colour (required). --}}
                                    <template x-if="products[line.product_id] && products[line.product_id].variants.length">
                                        <select :name="`items[${index}][variant_id]`" x-model="line.variant_id" required
                                            class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">
                                            <option value="">Select size / colour *</option>
                                            <template x-for="v in variantsOf(line)" :key="v.id">
                                                <option :value="String(v.id)" :selected="String(v.id) === String(line.variant_id)"
                                                    :disabled="v.stock <= 0 && !isOwnVariant(line, v)" x-text="variantLabel(line, v)"></option>
                                            </template>
                                        </select>
                                    </template>
                                    <p class="mt-1 text-[11px] text-gray-500" x-show="isOriginal(line) && optionText(line)">
                                        <span x-text="optionText(line)"></span>
                                        <span x-show="products[line.product_id] && currentPrice(line) !== Number(line.price)"
                                            x-text="'· ordered at ৳' + money(line.price)"></span>
                                    </p>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-500 mb-1">Quantity *</label>
                                    <input type="number" :name="`items[${index}][quantity]`" x-model.number="line.quantity" min="1" required
                                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none text-center">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-500 mb-1">Subtotal</label>
                                    <div class="flex items-center justify-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-bold text-gray-800"
                                        x-text="'৳' + money(lineTotal(line))"></div>
                                </div>

                                <div class="pt-5 flex justify-center">
                                    <button type="button" @click="removeLine(index)" x-show="lines.length > 1" title="Remove item"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-600 hover:text-white cursor-pointer">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="addLine()"
                        class="mt-3 inline-flex items-center gap-2 rounded-lg border border-brand-orange px-4 py-2 text-xs font-bold text-brand-orange transition hover:bg-brand-orange hover:text-white cursor-pointer">
                        <i class="fa-solid fa-plus text-xs"></i> Add Another Product
                    </button>
                </div>

                {{-- Customer Information --}}
                <div class="rounded-xl border border-brand-navy/10 bg-white p-5 shadow-xs">
                    <div class="flex items-center gap-2 mb-4 pb-2 border-b border-gray-100">
                        <i class="fa-solid fa-user-pen text-brand-orange text-sm"></i>
                        <h2 class="font-serif text-base font-bold text-gray-900">Customer & Shipping Information</h2>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Customer Name *</label>
                            <input type="text" name="name" value="{{ old('name', $order->name) }}" required
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Phone Number *</label>
                            <input type="text" name="phone" value="{{ old('phone', $order->phone) }}" required
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Email Address (Optional)</label>
                            <input type="email" name="email" value="{{ old('email', $order->email) }}"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Full Street Address *</label>
                            <input type="text" name="address" value="{{ old('address', $order->address) }}" required
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">District / City *</label>
                            <select name="city" x-model="district" required
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">
                                <option value="">Select District</option>
                                @foreach ($districts as $district)
                                    <option value="{{ $district }}" @selected(old('city', $order->city) === $district)>{{ $district }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Thana / Upazila</label>
                            <input type="text" name="thana" value="{{ old('thana', $order->thana) }}" placeholder="Thana"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Area</label>
                            <input type="text" name="area" value="{{ old('area', $order->area) }}" placeholder="Area"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Customer Note</label>
                            <textarea name="notes" rows="2" placeholder="Customer order note..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">{{ old('notes', $order->notes) }}</textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Admin Internal Note</label>
                            <textarea name="admin_note" rows="2" placeholder="Internal remarks for staff only..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">{{ old('admin_note', $order->admin_note) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Summary & Status Column --}}
            <div class="space-y-6">
                {{-- Payment & Status --}}
                <div class="rounded-xl border border-brand-navy/10 bg-white p-5 shadow-xs">
                    <div class="flex items-center gap-2 mb-4 pb-2 border-b border-gray-100">
                        <i class="fa-solid fa-sliders text-brand-orange text-sm"></i>
                        <h2 class="font-serif text-base font-bold text-gray-900">Status & Payment</h2>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Order Status *</label>
                            <select name="status" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">
                                @foreach (\App\Http\Controllers\Admin\OrderController::STATUSES as $status)
                                    <option value="{{ $status }}" @selected(old('status', $order->status) === $status)>
                                        {{ \App\Models\Order::statusLabel($status) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Payment Method *</label>
                            <select name="payment_method" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">
                                <option value="cod" @selected(old('payment_method', $order->payment_method) === 'cod')>Cash on Delivery</option>
                                <option value="manual" @selected(old('payment_method', $order->payment_method) === 'manual')>Manual / Bank / bKash</option>
                                <option value="piprapay" @selected(old('payment_method', $order->payment_method) === 'piprapay')>PipraPay Gateway</option>
                                @foreach (\App\Support\PaymentMethods::MANUAL as $pm)
                                    <option value="{{ $pm }}" @selected(old('payment_method', $order->payment_method) === $pm)>{{ \App\Support\PaymentMethods::label($pm) }} (Send Money)</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Payment Status *</label>
                            <select name="payment_status" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs focus:border-brand-orange focus:ring-1 focus:ring-brand-orange focus:outline-none">
                                <option value="unpaid" @selected(old('payment_status', $order->payment_status) === 'unpaid')>Unpaid</option>
                                <option value="paid" @selected(old('payment_status', $order->payment_status) === 'paid')>Paid</option>
                                <option value="refunded" @selected(old('payment_status', $order->payment_status) === 'refunded')>Refunded</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Totals Card --}}
                <div class="rounded-xl border border-brand-navy/10 bg-white p-5 shadow-xs">
                    <div class="flex items-center gap-2 mb-4 pb-2 border-b border-gray-100">
                        <i class="fa-solid fa-receipt text-brand-orange text-sm"></i>
                        <h2 class="font-serif text-base font-bold text-gray-900">Order Totals</h2>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div class="flex items-center justify-between py-1">
                            <span class="text-gray-500 font-medium">Subtotal</span>
                            <span class="font-bold text-gray-800 text-sm" x-text="'৳' + money(subtotal)"></span>
                        </div>

                        <div class="flex items-center justify-between gap-2 py-1">
                            <label class="text-gray-500 font-medium">Discount (৳)</label>
                            <input type="number" name="discount" x-model.number="discount" min="0" step="1"
                                class="w-24 rounded-lg border border-gray-300 px-2.5 py-1 text-right text-xs font-semibold focus:border-brand-orange focus:outline-none">
                        </div>

                        <div class="flex items-center justify-between gap-2 py-1">
                            <label class="text-gray-500 font-medium">Shipping Fee (৳)</label>
                            <input type="number" name="shipping_fee" x-model.number="shipping" min="0" step="1"
                                class="w-24 rounded-lg border border-gray-300 px-2.5 py-1 text-right text-xs font-semibold focus:border-brand-orange focus:outline-none">
                        </div>

                        <div class="flex justify-between items-center border-t border-gray-200 pt-3 text-sm font-bold">
                            <span class="text-gray-900">Total Amount</span>
                            <span class="text-brand-orange text-base" x-text="'৳' + money(total)"></span>
                        </div>
                    </div>

                    <button type="button" @click="confirmSave()"
                        class="mt-5 w-full flex items-center justify-center gap-2 rounded-xl bg-brand-orange hover:bg-brand-navy py-3 px-4 text-xs font-bold uppercase tracking-wider text-white transition shadow-sm cursor-pointer">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Save Changes</span>
                    </button>
                    <p class="mt-2 text-center text-[11px] text-gray-400">Inventory stock will automatically be synchronized.</p>
                </div>
            </div>
        </form>

        {{-- Edit Confirmation Modal --}}
        <div x-show="showConfirmModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-black/5"
                @click.away="showConfirmModal = false">
                <div class="flex items-center gap-3 pb-3 border-b border-gray-100">
                    <div class="h-10 w-10 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-pen-to-square text-lg"></i>
                    </div>
                    <div>
                        <h3 class="font-serif text-base font-bold text-gray-900">Confirm Order Update</h3>
                        <p class="text-xs text-gray-500">Order #{{ $order->order_number }}</p>
                    </div>
                </div>
                <div class="mt-3 text-xs text-gray-600 leading-relaxed">
                    Are you sure you want to save these changes? The customer details, items, stock adjustments, and total payable will be updated.
                </div>
                <div class="mt-5 flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                    <button type="button" @click="showConfirmModal = false"
                        class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="button" @click="submitForm()"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-brand-orange px-4 py-2 text-xs font-bold text-white hover:bg-brand-navy transition cursor-pointer">
                        <i class="fa-solid fa-check"></i>
                        <span>Yes, Save Changes</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function editOrder(products, initialLines, insideFee, outsideFee, initialDistrict, initialDiscount, initialShipping, freeThreshold) {
            const blankLine = () => ({ id: null, product_id: '', original_product_id: '', variant_id: '', original_variant_id: '', name: '', price: 0, options: {}, quantity: 1 });
            const hasShipping = initialShipping !== null && initialShipping !== '' && !isNaN(Number(initialShipping));

            return {
                products,
                lines: initialLines && initialLines.length > 0 ? initialLines : [blankLine()],
                district: initialDistrict || '',
                discount: Number(initialDiscount) || 0,
                // Keep the order's own delivery charge (0 for free delivery); only fall
                // back to the area rate when there is none.
                shipping: hasShipping ? Number(initialShipping) : (initialDistrict === 'Dhaka' ? insideFee : outsideFee),
                wasFreeDelivery: hasShipping && Number(initialShipping) === 0,
                showConfirmModal: false,

                addLine() {
                    this.lines.push(blankLine());
                },
                removeLine(index) {
                    if (this.lines.length > 1) {
                        this.lines.splice(index, 1);
                    }
                },
                /** Existing line with its original product and variant: priced as ordered. */
                isOriginal(line) {
                    return !!line.id && String(line.product_id || '') === String(line.original_product_id || '')
                        && (!line.variant_id || String(line.variant_id) === String(line.original_variant_id || ''));
                },
                /** "7,648.50" / "7,649": decimals only when there are paise (as the shop shows prices). */
                money(value) {
                    const n = Math.round((Number(value) || 0) * 100) / 100;
                    return n.toLocaleString('en-US', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 });
                },
                /** The variant this line was ordered as (kept selectable even if since deactivated). */
                isOwnVariant(line, v) {
                    return !!line.id && String(line.product_id) === String(line.original_product_id)
                        && String(v.id) === String(line.original_variant_id || '');
                },
                variantsOf(line) {
                    const product = this.products[line.product_id];
                    return product && product.variants ? product.variants.filter((v) => v.active || this.isOwnVariant(line, v)) : [];
                },
                variantLabel(line, v) {
                    const stock = v.stock > 0 ? v.stock + ' in stock' : (this.isOwnVariant(line, v) ? 'none left besides this order' : 'out of stock');
                    return v.label + ' — ৳' + this.money(v.price) + ' (' + stock + ')' + (v.active ? '' : ' — inactive');
                },
                /** Today's unit price for the line's product / variant (0 until a variant is picked). */
                currentPrice(line) {
                    const product = this.products[line.product_id];
                    if (!product) {
                        return 0;
                    }
                    if (product.variants && product.variants.length) {
                        const variant = product.variants.find((v) => String(v.id) === String(line.variant_id));
                        return variant ? variant.price : 0;
                    }
                    return product.price;
                },
                optionText(line) {
                    return Object.entries(line.options || {}).map(([k, v]) => k + ': ' + v).join(', ');
                },
                lineTotal(line) {
                    const price = this.isOriginal(line) ? Number(line.price) : this.currentPrice(line);
                    return Math.round(price * (line.quantity || 0) * 100) / 100;
                },
                get subtotal() {
                    return Math.round(this.lines.reduce((sum, line) => sum + this.lineTotal(line), 0) * 100) / 100;
                },
                get total() {
                    return Math.round((Math.max(0, this.subtotal - (this.discount || 0)) + (this.shipping || 0)) * 100) / 100;
                },
                init() {
                    // Only a district change re-prices delivery; free delivery stays free,
                    // and the storefront's free-delivery threshold applies.
                    this.$watch('district', (value) => {
                        if (!value || this.wasFreeDelivery) {
                            return;
                        }
                        const free = freeThreshold && this.subtotal >= freeThreshold;
                        this.shipping = free ? 0 : (value === 'Dhaka' ? insideFee : outsideFee);
                    });
                },
                confirmSave() {
                    // form.submit() skips HTML validation, so check first.
                    if (!document.getElementById('edit-order-form').reportValidity()) {
                        return;
                    }
                    this.showConfirmModal = true;
                },
                submitForm() {
                    this.showConfirmModal = false;
                    document.getElementById('edit-order-form').submit();
                }
            };
        }
    </script>
</x-admin-layout>
