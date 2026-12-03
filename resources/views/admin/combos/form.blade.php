<x-admin-layout :title="($combo->exists ? 'Edit Combo' : 'New Combo').' - Sattwik Foods Admin'">
    @php
        $input = 'mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none';
        $card = 'rounded-xl bg-white p-5 shadow-sm ring-1 ring-brand-navy/5 sm:p-6';
        $rows = old('items', $rows);
        $rows = array_values(array_pad(array_values($rows), max(3, count($rows)), ['product_id' => '', 'quantity' => 1]));
        $priceMode = old('price_mode', 'price');
        $comboPrice = old('combo_price', $combo->exists ? (float) $combo->price : '');
        $discount = old('discount', $combo->exists ? max(0, (float) $combo->old_price - (float) $combo->price) : '');
        $catalog = $products->mapWithKeys(fn ($p) => [$p->id => (float) $p->price]);
    @endphp

    <h1 class="font-serif text-2xl font-bold">{{ $combo->exists ? 'কম্বো এডিট' : 'নতুন কম্বো অফার' }}</h1>

    <form action="{{ $combo->exists ? route('admin.combos.update', $combo) : route('admin.combos.store') }}" method="POST" enctype="multipart/form-data"
        class="mt-6 max-w-3xl space-y-5"
        x-data="comboForm({ rows: @js($rows), prices: @js($catalog), mode: @js($priceMode), comboPrice: @js($comboPrice), discount: @js($discount) })">
        @csrf
        @if ($combo->exists) @method('PUT') @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="{{ $card }}">
            <label class="text-sm font-medium">কম্বোর নাম *</label>
            <input type="text" name="name" value="{{ old('name', $combo->name) }}" required maxlength="255" placeholder="যেমন: গাওয়া ঘি ফ্যামিলি কম্বো (২৫০ + ৫০০ গ্রাম)" class="{{ $input }}">
            <label class="mt-4 flex items-center gap-2">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $combo->is_active ?? true)) class="h-4 w-4 rounded border-brand-navy/30 text-brand-orange">
                <span class="text-sm font-medium">চালু (সাইটে দেখাবে)</span>
            </label>
        </div>

        {{-- Items --}}
        <div class="{{ $card }}">
            <h2 class="text-base font-bold">কম্বোতে কী কী থাকবে <span class="text-xs font-normal text-brand-navy/50">(২–৪টা পণ্য)</span></h2>
            <div class="mt-4 space-y-3">
                <template x-for="(row, i) in rows" :key="i">
                    <div class="flex items-center gap-2">
                        <select :name="`items[${i}][product_id]`" x-model="row.product_id" class="{{ $input }} !mt-0 flex-1">
                            <option value="">— পণ্য বেছে নিন —</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }} — ৳{{ number_format((float) $product->price) }}{{ $product->is_active ? '' : ' (বন্ধ)' }}</option>
                            @endforeach
                        </select>
                        <span class="text-sm text-brand-navy/50">×</span>
                        <input type="number" :name="`items[${i}][quantity]`" x-model.number="row.quantity" min="1" max="20" class="{{ $input }} !mt-0 w-20 text-center">
                        <button type="button" @click="rows.splice(i, 1)" x-show="rows.length > 2" class="grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-red-200 text-red-600" aria-label="সরান"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                </template>
                <button type="button" @click="rows.push({ product_id: '', quantity: 1 })" x-show="rows.length < 4" class="text-sm font-semibold text-brand-orange"><i class="fa-solid fa-plus"></i> আরেকটা পণ্য</button>
            </div>
        </div>

        {{-- Price --}}
        <div class="{{ $card }}">
            <h2 class="text-base font-bold">দাম</h2>
            <div class="mt-4 flex flex-wrap gap-4 text-sm">
                <label class="flex items-center gap-2"><input type="radio" name="price_mode" value="price" x-model="mode"> কম্বোর দাম লিখব</label>
                <label class="flex items-center gap-2"><input type="radio" name="price_mode" value="discount" x-model="mode"> কত টাকা ছাড় লিখব</label>
            </div>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div x-show="mode === 'price'">
                    <label class="text-sm font-medium">কম্বোর দাম (৳)</label>
                    <input type="number" name="combo_price" x-model.number="comboPrice" min="1" step="1" class="{{ $input }}">
                </div>
                <div x-show="mode === 'discount'">
                    <label class="text-sm font-medium">ছাড়ের পরিমাণ (৳)</label>
                    <input type="number" name="discount" x-model.number="discount" min="0" step="1" class="{{ $input }}">
                </div>
            </div>
            <div class="mt-4 grid grid-cols-3 gap-2 text-center text-sm">
                <div class="rounded-lg border border-brand-navy/10 p-3"><p class="text-xs text-brand-navy/50">রেগুলার মোট দাম</p><p class="text-lg font-semibold" x-text="'৳' + fmt(regular)"></p></div>
                <div class="rounded-lg border border-brand-orange/40 bg-brand-orange/5 p-3"><p class="text-xs text-brand-navy/50">কম্বোর দাম</p><p class="text-lg font-bold text-brand-orange" x-text="'৳' + fmt(price)"></p></div>
                <div class="rounded-lg border border-green-200 bg-green-50 p-3"><p class="text-xs text-brand-navy/50">একসাথে কিনলে ছাড়</p><p class="text-lg font-semibold text-green-700" x-text="'৳' + fmt(save)"></p></div>
            </div>
            <p class="mt-2 text-xs text-red-600" x-show="regular > 0 && (price <= 0 || price >= regular)">কম্বোর দাম রেগুলার মোট দামের চেয়ে কম হতে হবে।</p>
        </div>

        {{-- Picture + text --}}
        <div class="{{ $card }}">
            <label class="text-sm font-medium">কম্বোর ছবি <span class="text-xs font-normal text-brand-navy/50">(না দিলে প্রথম পণ্যের ছবি দেখাবে)</span></label>
            <input type="file" name="image" accept="image/*" class="mt-1 w-full rounded-lg border border-brand-navy/15 bg-white px-4 py-2 text-sm">
            @if ($combo->main_image)
                <img src="{{ image_url($combo->main_image) }}" alt="" class="mt-2 h-20 w-20 rounded-lg object-cover">
            @endif
            <label class="mt-4 block text-sm font-medium">ছোট বিবরণ <span class="text-xs font-normal text-brand-navy/50">(খালি রাখলে পণ্যগুলোর তালিকা বসবে)</span></label>
            <input type="text" name="short_description" value="{{ old('short_description', $combo->short_description) }}" maxlength="500" class="{{ $input }}">
            <label class="mt-4 block text-sm font-medium">বিস্তারিত বিবরণ</label>
            <textarea name="description" rows="5" class="{{ $input }}">{{ old('description', $combo->description) }}</textarea>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="rounded-lg bg-brand-orange px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-navy">Save</button>
            <a href="{{ route('admin.combos.index') }}" class="rounded-lg border border-brand-navy/15 px-6 py-2.5 text-sm font-medium hover:bg-brand-bg">Cancel</a>
        </div>
    </form>

    <script>
        function comboForm(cfg) {
            return {
                ...cfg,
                get regular() {
                    return this.rows.reduce((sum, r) => sum + (this.prices[r.product_id] || 0) * (parseInt(r.quantity, 10) || 0), 0);
                },
                get price() {
                    return this.mode === 'price' ? (parseFloat(this.comboPrice) || 0) : Math.max(0, this.regular - (parseFloat(this.discount) || 0));
                },
                get save() { return Math.max(0, this.regular - this.price); },
                fmt(n) { return Math.round(n).toLocaleString('en-US'); },
            };
        }
    </script>
</x-admin-layout>
