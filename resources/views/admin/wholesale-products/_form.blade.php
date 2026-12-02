@php
    $input = 'mt-1.5 w-full rounded-lg border border-brand-navy/15 bg-white px-3 py-2.5 text-sm focus:border-brand-orange focus:outline-none';
    $label = 'block text-xs font-semibold text-brand-navy/70';
    $card = 'rounded-xl bg-white p-6 shadow-sm ring-1 ring-brand-navy/5';
@endphp

@if ($errors->any())
    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
        <ul class="list-inside list-disc">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid gap-5 lg:grid-cols-[1fr_340px]">
    <div class="space-y-5">
        <div class="{{ $card }}">
            <h2 class="text-sm font-bold text-brand-navy">Product details</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="wp-name" class="{{ $label }}">Product name <span class="text-red-500">*</span></label>
                    <input id="wp-name" type="text" name="name" value="{{ old('name', $product->name) }}" required maxlength="200" placeholder="e.g. CeraVe Daily Moisturizing Lotion 12 OZ" class="{{ $input }}">
                </div>
                <div>
                    <label for="wp-brand" class="{{ $label }}">Brand</label>
                    <input id="wp-brand" type="text" name="brand" value="{{ old('brand', $product->brand) }}" maxlength="120" placeholder="e.g. CeraVe" class="{{ $input }}">
                </div>
                <div>
                    <label for="wp-sku" class="{{ $label }}">SKU</label>
                    <input id="wp-sku" type="text" name="sku" value="{{ old('sku', $product->sku) }}" maxlength="80" placeholder="e.g. VCP37112" class="{{ $input }}">
                </div>
                <div class="sm:col-span-2">
                    <label for="wp-desc" class="{{ $label }}">Description</label>
                    <textarea id="wp-desc" name="description" rows="5" maxlength="5000" placeholder="Short description shown on the product page" class="{{ $input }} resize-y">{{ old('description', $product->description) }}</textarea>
                </div>
            </div>
        </div>

        <div class="{{ $card }}">
            <h2 class="text-sm font-bold text-brand-navy">Pack &amp; price</h2>
            <p class="mt-1 text-xs text-brand-navy/45">Wholesalers order in cases. Case price = price per unit × units per case.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-3" x-data="{ price: {{ (float) old('price', $product->price ?? 0) }}, qty: {{ (int) old('case_qty', $product->case_qty ?? 1) }} }">
                <div>
                    <label for="wp-size" class="{{ $label }}">Size</label>
                    <input id="wp-size" type="text" name="size" value="{{ old('size', $product->size) }}" maxlength="60" placeholder="e.g. 12 OZ" class="{{ $input }}">
                </div>
                <div>
                    <label for="wp-unit" class="{{ $label }}">Sales unit <span class="text-red-500">*</span></label>
                    <select id="wp-unit" name="sales_unit" class="{{ $input }} cursor-pointer">
                        @foreach (\App\Models\WholesaleProduct::SALES_UNITS as $u)
                            <option value="{{ $u }}" @selected(old('sales_unit', $product->sales_unit) === $u)>{{ $u }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="wp-case" class="{{ $label }}">Units per case <span class="text-red-500">*</span></label>
                    <input id="wp-case" type="number" name="case_qty" x-model.number="qty" value="{{ old('case_qty', $product->case_qty) }}" required min="1" max="100000" class="{{ $input }}">
                </div>
                <div>
                    <label for="wp-price" class="{{ $label }}">Price per unit (৳) <span class="text-red-500">*</span></label>
                    <input id="wp-price" type="number" name="price" x-model.number="price" value="{{ old('price', $product->price) }}" required min="0" step="0.01" class="{{ $input }}">
                </div>
                <div>
                    <label for="wp-min" class="{{ $label }}">Minimum cases per order <span class="text-red-500">*</span></label>
                    <input id="wp-min" type="number" name="min_cases" value="{{ old('min_cases', $product->min_cases) }}" required min="1" max="10000" class="{{ $input }}">
                </div>
                <div>
                    <span class="{{ $label }}">Price per case</span>
                    <p class="mt-1.5 rounded-lg bg-brand-orange/10 px-3 py-2.5 text-sm font-bold text-brand-orange">
                        ৳ <span x-text="((price || 0) * (qty || 0)).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                    </p>
                </div>
            </div>
        </div>

        <div class="{{ $card }}">
            <h2 class="text-sm font-bold text-brand-navy">Pictures</h2>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="wp-image" class="{{ $label }}">Main picture @unless ($product->image)<span class="text-red-500">*</span>@endunless</label>
                    @if ($product->image)
                        <img src="{{ image_url($product->image) }}" alt="" class="mt-2 h-32 w-32 rounded-lg bg-brand-navy/[0.03] object-contain ring-1 ring-brand-navy/10">
                        <p class="mt-1 text-[11px] text-brand-navy/45">Choose a new file only to replace it.</p>
                    @endif
                    <input id="wp-image" type="file" name="image" accept="image/png,image/jpeg,image/webp" @unless ($product->image) required @endunless
                        class="mt-2 block w-full text-sm text-brand-navy/70 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-navy file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-brand-orange">
                </div>
                <div>
                    <label for="wp-gallery" class="{{ $label }}">More pictures (optional, up to 8)</label>
                    <input id="wp-gallery" type="file" name="gallery[]" multiple accept="image/png,image/jpeg,image/webp"
                        class="mt-2 block w-full text-sm text-brand-navy/70 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-navy/10 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-brand-navy hover:file:bg-brand-orange hover:file:text-white">
                    <p class="mt-1 text-[11px] text-brand-navy/45">JPG, PNG or WEBP, max 4 MB each.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-5">
        <div class="{{ $card }}">
            <h2 class="text-sm font-bold text-brand-navy">Section</h2>
            <select name="wholesale_section_id" class="{{ $input }} cursor-pointer">
                <option value="">— No section (shown under "Other products") —</option>
                @foreach ($sections as $s)
                    <option value="{{ $s->id }}" @selected((string) old('wholesale_section_id', $product->wholesale_section_id) === (string) $s->id)>{{ $s->name }}{{ $s->is_active ? '' : ' (hidden)' }}</option>
                @endforeach
            </select>
            <a href="{{ route('admin.wholesale-sections.index') }}" class="mt-2 inline-block text-xs font-semibold text-brand-orange hover:underline">+ Manage sections</a>

            <label for="wp-sort" class="{{ $label }} mt-5">Order inside the section</label>
            <input id="wp-sort" type="number" name="sort_order" value="{{ old('sort_order', $product->sort_order ?? 0) }}" min="0" max="9999" class="{{ $input }}">
            <p class="mt-1 text-[11px] text-brand-navy/45">Lower numbers show first.</p>
        </div>

        <div class="{{ $card }} space-y-4">
            <h2 class="text-sm font-bold text-brand-navy">Visibility</h2>
            <label class="flex items-start gap-3">
                <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : ($product->is_active ?? true)) class="mt-0.5 h-4 w-4 rounded border-gray-300 text-brand-orange focus:ring-brand-orange">
                <span><span class="block text-sm font-semibold text-brand-navy">Show on wholesale page</span><span class="text-xs text-brand-navy/45">Untick to hide without deleting.</span></span>
            </label>
            <label class="flex items-start gap-3">
                <input type="checkbox" name="in_stock" value="1" @checked($errors->any() ? old('in_stock') : ($product->in_stock ?? true)) class="mt-0.5 h-4 w-4 rounded border-gray-300 text-brand-orange focus:ring-brand-orange">
                <span><span class="block text-sm font-semibold text-brand-navy">In stock</span><span class="text-xs text-brand-navy/45">Out-of-stock items can't be added to cart.</span></span>
            </label>
        </div>

        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-brand-orange px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-navy cursor-pointer">
            <i class="fa-solid fa-floppy-disk"></i> {{ $product->exists ? 'Save changes' : 'Add product' }}
        </button>
    </div>
</div>
