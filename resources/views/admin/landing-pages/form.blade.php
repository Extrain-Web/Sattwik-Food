<x-admin-layout :title="($page->exists ? 'Edit Landing Page' : 'New Landing Page').' - Sattwik Foods Admin'">
    @php
        $input = 'mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none';
        $card = 'rounded-xl bg-white p-5 shadow-sm ring-1 ring-brand-navy/5 sm:p-6';
        $chosen = array_map('intval', old('product_ids', $page->product_ids ?? []));
        $gallery = $page->gallery ?? [];
        $hero = \App\Models\LandingPage::imageUrl($page->hero_image);
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-serif text-2xl font-bold">{{ $page->exists ? 'ল্যান্ডিং পেজ এডিট' : 'নতুন ল্যান্ডিং পেজ' }}</h1>
        @if ($page->exists)
            <a href="{{ route('landing.show', $page) }}" target="_blank" class="rounded-lg border border-brand-navy/15 px-4 py-2 text-sm font-semibold hover:bg-brand-bg"><i class="fa-solid fa-eye"></i> পেজ দেখুন</a>
        @endif
    </div>

    <form action="{{ $page->exists ? route('admin.landing-pages.update', $page) : route('admin.landing-pages.store') }}" method="POST" enctype="multipart/form-data" class="mt-6 max-w-4xl space-y-5">
        @csrf
        @if ($page->exists) @method('PUT') @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- Basics --}}
        <div class="{{ $card }}">
            <h2 class="text-base font-bold">সাধারণ</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-medium">মেনুর নাম *</label>
                    <input type="text" name="name" value="{{ old('name', $page->name) }}" required maxlength="60" placeholder="যেমন: গাওয়া ঘি" class="{{ $input }}">
                </div>
                <div>
                    <label class="text-sm font-medium">পেজের URL * <span class="text-xs font-normal text-brand-navy/50">(ইংরেজিতে)</span></label>
                    <div class="mt-1 flex">
                        <span class="flex items-center rounded-l-lg border border-r-0 border-brand-navy/15 bg-brand-bg px-3 text-xs text-brand-navy/60">{{ url('/') }}/</span>
                        <input type="text" name="slug" value="{{ old('slug', $page->slug) }}" maxlength="80" placeholder="gawa-ghee" class="w-full rounded-r-lg border border-brand-navy/15 px-3 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                    </div>
                </div>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $page->is_active)) class="h-4 w-4 rounded border-brand-navy/30 text-brand-orange">
                    <span class="text-sm font-medium">চালু (সাইটে দেখা যাবে)</span>
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="show_in_menu" value="1" @checked(old('show_in_menu', $page->show_in_menu)) class="h-4 w-4 rounded border-brand-navy/30 text-brand-orange">
                    <span class="text-sm font-medium">ওপরের মেনুতে দেখাবে</span>
                </label>
                <div>
                    <label class="text-sm font-medium">মেনুতে ক্রম</label>
                    <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $page->sort_order) }}" class="{{ $input }}">
                </div>
            </div>
        </div>

        {{-- Hero --}}
        <div class="{{ $card }}">
            <h2 class="text-base font-bold">হিরো (পেজের ওপরের অংশ)</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-medium">ছোট লাইন</label>
                    <input type="text" name="kicker" value="{{ old('kicker', $page->kicker) }}" maxlength="120" placeholder="Sattwik Foods-এর" class="{{ $input }}">
                </div>
                <div>
                    <label class="text-sm font-medium">বড় হেডলাইন *</label>
                    <input type="text" name="headline" value="{{ old('headline', $page->headline) }}" required maxlength="120" placeholder="গাওয়া ঘি" class="{{ $input }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">সোনালি রিবন</label>
                    <input type="text" name="ribbon" value="{{ old('ribbon', $page->ribbon) }}" maxlength="120" placeholder="স্বাদে ও ঘ্রাণে অতুলনীয়" class="{{ $input }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">টিক-চিহ্ন দেওয়া পয়েন্ট <span class="text-xs font-normal text-brand-navy/50">(প্রতি লাইনে একটা)</span></label>
                    <textarea name="points" rows="4" class="{{ $input }}">{{ old('points', $page->points) }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">হিরোর ছবি <span class="text-xs font-normal text-brand-navy/50">(ডানদিকে দেখাবে; চওড়া ছবি ভালো)</span></label>
                    <input type="file" name="hero_image" accept="image/*" class="mt-1 w-full rounded-lg border border-brand-navy/15 bg-white px-4 py-2 text-sm">
                    @if ($hero)
                        <div class="mt-2 flex items-center gap-3">
                            <img src="{{ $hero }}" alt="" class="h-16 w-28 rounded-lg object-cover ring-1 ring-brand-navy/10">
                            <label class="flex items-center gap-2 text-xs text-red-600"><input type="checkbox" name="remove_hero_image" value="1"> ছবি সরিয়ে দিন</label>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Packs --}}
        <div class="{{ $card }}">
            <h2 class="text-base font-bold">কোন প্যাকগুলো দেখাবে</h2>
            <p class="mt-1 text-xs text-brand-navy/50">একটাও না বাছলে সব চালু প্রোডাক্ট দেখাবে। কম্বো অফারও বাছা যায়।</p>
            <div class="mt-4 grid gap-2 sm:grid-cols-2">
                @foreach ($products as $product)
                    <label class="flex items-center gap-3 rounded-lg border border-brand-navy/10 px-3 py-2 {{ $product->is_active ? '' : 'opacity-50' }}">
                        <input type="checkbox" name="product_ids[]" value="{{ $product->id }}" @checked(in_array($product->id, $chosen, true)) class="h-4 w-4 rounded border-brand-navy/30 text-brand-orange">
                        <img src="{{ image_url($product->main_image) }}" alt="" class="h-9 w-9 rounded object-cover">
                        <span class="min-w-0 flex-1 text-sm">
                            <span class="block truncate font-medium">{{ $product->name }}</span>
                            <span class="text-xs text-brand-navy/50">৳{{ number_format((float) $product->price) }}@if ($product->is_combo) · কম্বো @endif @unless ($product->is_active) · বন্ধ @endunless</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        {{-- Why + gallery + FAQ --}}
        <div class="{{ $card }}">
            <h2 class="text-base font-bold">নিচের অংশ</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">"কেন আমাদের" শিরোনাম</label>
                    <input type="text" name="why_title" value="{{ old('why_title', $page->why_title) }}" maxlength="150" placeholder="কেন Sattwik Foods-এর গাওয়া ঘি?" class="{{ $input }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">"কেন আমাদের" কার্ড <span class="text-xs font-normal text-brand-navy/50">(প্রতি লাইনে একটা; খালি রাখলে অংশটা দেখাবে না)</span></label>
                    <textarea name="why_points" rows="4" class="{{ $input }}">{{ old('why_points', $page->why_points) }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">ছবির অংশের শিরোনাম</label>
                    <input type="text" name="gallery_title" value="{{ old('gallery_title', $page->gallery_title) }}" maxlength="150" placeholder="প্রতিটি রান্নায় স্বাদের ছোঁয়া" class="{{ $input }}">
                </div>
                @for ($i = 0; $i < 4; $i++)
                    @php $slot = $gallery[$i] ?? null; $slotUrl = \App\Models\LandingPage::imageUrl($slot['image'] ?? null); @endphp
                    <div class="rounded-lg border border-dashed border-brand-navy/15 p-3">
                        <p class="text-xs font-semibold text-brand-navy/60">ছবি {{ $i + 1 }}</p>
                        @if ($slotUrl)
                            <img src="{{ $slotUrl }}" alt="" class="mt-2 h-20 w-full rounded object-cover">
                            <label class="mt-1 flex items-center gap-2 text-xs text-red-600"><input type="checkbox" name="gallery_remove[{{ $i }}]" value="1"> সরিয়ে দিন</label>
                        @endif
                        <input type="file" name="gallery_image[{{ $i }}]" accept="image/*" class="mt-2 w-full text-xs">
                        <input type="text" name="gallery_caption[{{ $i }}]" value="{{ old("gallery_caption.$i", $slot['caption'] ?? '') }}" maxlength="120" placeholder="ছবির নিচের লেখা" class="{{ $input }} !py-2">
                    </div>
                @endfor
                <label class="flex items-center gap-2 sm:col-span-2">
                    <input type="checkbox" name="show_faq" value="1" @checked(old('show_faq', $page->show_faq)) class="h-4 w-4 rounded border-brand-navy/30 text-brand-orange">
                    <span class="text-sm font-medium">পেজের নিচে FAQ দেখাবে <a href="{{ route('admin.faqs.index') }}" class="text-xs text-brand-orange underline">(FAQ এডিট)</a></span>
                </label>
            </div>
        </div>

        {{-- SEO --}}
        <div class="{{ $card }}">
            <h2 class="text-base font-bold">SEO <span class="text-xs font-normal text-brand-navy/50">(ঐচ্ছিক — Google ও Facebook শেয়ারে যা দেখাবে)</span></h2>
            <div class="mt-4 grid gap-4">
                <input type="text" name="meta_title" value="{{ old('meta_title', $page->meta_title) }}" maxlength="255" placeholder="পেজের টাইটেল" class="{{ $input }}">
                <textarea name="meta_description" rows="2" maxlength="500" placeholder="ছোট বিবরণ" class="{{ $input }}">{{ old('meta_description', $page->meta_description) }}</textarea>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="rounded-lg bg-brand-orange px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-navy">Save</button>
            <a href="{{ route('admin.landing-pages.index') }}" class="rounded-lg border border-brand-navy/15 px-6 py-2.5 text-sm font-medium hover:bg-brand-bg">Cancel</a>
        </div>
    </form>
</x-admin-layout>
