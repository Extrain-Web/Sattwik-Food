@if ($errors->any())
    <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
        <ul class="list-inside list-disc">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label class="text-sm font-medium">Type</label>
        <select name="type" class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
            <option value="hero" @selected(old('type', $banner->type ?? '') === 'hero')>Hero (main slider)</option>
            <option value="promo" @selected(old('type', $banner->type ?? '') === 'promo')>Promo (two-banner rows)</option>
        </select>
    </div>

    <div>
        <label class="text-sm font-medium">Link URL</label>
        <input type="text" name="link" value="{{ old('link', $banner->link ?? '') }}" placeholder="e.g. /shop or https://..."
            class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
        <p class="mt-1 text-xs text-brand-navy/40">Where the banner links to when clicked (defaults to the shop).</p>
    </div>

    <div class="sm:col-span-2">
        <label class="text-sm font-medium">Title <span class="font-normal text-brand-navy/40">(used as the image's alt text)</span></label>
        <input type="text" name="title" value="{{ old('title', $banner->title ?? '') }}"
            class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
        <p class="mt-1 text-xs text-brand-navy/40">Banners are image-only: put any text you want shoppers to see into the image itself.</p>
    </div>

    <div class="sm:col-span-2">
        <label class="text-sm font-medium">Image @if (empty($banner) || ! $banner->image)<span class="text-red-500">*</span>@endif</label>
        <input type="file" name="image" accept="image/*" @if (empty($banner) || ! $banner->image) required @endif
            onchange="if(this.files[0].size > 5 * 1024 * 1024) { alert('Image size is too large! Please select an image under 5MB.'); this.value = ''; }"
            class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2 text-sm">
        <p class="mt-1 text-xs text-brand-navy/50">
            Recommended size &mdash; <strong>Hero:</strong> 1672&times;856
            &nbsp;•&nbsp; <strong>Promo #1–2</strong> (row after Flash Sale): 1080&times;590 &nbsp;•&nbsp; <strong>Promo #3–4</strong> (row after Best Sellers): 1080&times;398.
            Promo order = Sort order; only the first 4 active promos are shown. Max size: 5MB.
        </p>
        @if (! empty($banner) && $banner->image)
            <img src="{{ image_url($banner->image) }}" class="mt-2 h-16 w-28 rounded-lg object-cover">
        @endif
    </div>

    {{-- Kept for a future design: the current home page shows the image only. --}}
    <div class="sm:col-span-2 grid gap-5 rounded-lg border border-dashed border-brand-navy/15 bg-brand-bg/40 p-4 sm:grid-cols-3">
        <p class="text-xs text-brand-navy/50 sm:col-span-3">
            <i class="fa-solid fa-circle-info"></i> <strong>Not shown in the current design</strong> &mdash; the fields below are saved but the home page displays the banner image only.
        </p>
        <div>
            <label class="text-sm font-medium text-brand-navy/60">Badge Text</label>
            <input type="text" name="badge_text" value="{{ old('badge_text', $banner->badge_text ?? '') }}" placeholder="e.g. 10% OFF"
                class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
        </div>
        <div>
            <label class="text-sm font-medium text-brand-navy/60">Button Text</label>
            <input type="text" name="button_text" value="{{ old('button_text', $banner->button_text ?? '') }}" placeholder="e.g. Shop Now"
                class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
        </div>
        <div>
            <label class="text-sm font-medium text-brand-navy/60">Subtitle</label>
            <input type="text" name="subtitle" value="{{ old('subtitle', $banner->subtitle ?? '') }}"
                class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
        </div>
    </div>

    <div>
        <label class="text-sm font-medium">Sort Order</label>
        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $banner->sort_order ?? 0) }}"
            class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
    </div>

    <div class="flex items-center gap-2 sm:col-span-2">
        <input type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $banner->is_active ?? true))
            class="h-4 w-4 rounded border-brand-navy/30 text-brand-orange focus:ring-brand-orange">
        <label for="is_active" class="text-sm font-medium">Active</label>
    </div>
</div>

<div class="mt-6 flex gap-3">
    <button type="submit" class="rounded-lg bg-brand-orange px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-navy">Save</button>
    <a href="{{ route('admin.banners.index') }}" class="rounded-lg border border-brand-navy/15 px-6 py-2.5 text-sm font-medium hover:bg-brand-bg">Cancel</a>
</div>
