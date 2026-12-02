<x-layout
    title="গাওয়া ঘি — স্বাদে ও ঘ্রাণে অতুলনীয় | Sattwik Foods"
    description="Sattwik Foods-এর খাঁটি গাওয়া ঘি — বিশ্বস্ত খামারের দুধ থেকে তৈরি, কোনো কৃত্রিম রং বা সংরক্ষক নেই। ২৫০ ও ৫০০ গ্রাম প্যাক, সারা বাংলাদেশে ক্যাশ অন ডেলিভারি।"
    image="sattwik/hero-banner.webp"
>
    @php
        $bn = fn ($n) => strtr(number_format((float) $n, fmod((float) $n, 1) ? 2 : 0), ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
        $sizeOf = fn ($product) => trim(explode('—', $product->name, 2)[1] ?? $product->name);
        $nameOf = fn ($product) => trim(explode('—', $product->name, 2)[0]);

        $packData = $packs->map(fn ($p) => [
            'id' => $p->id,
            'size' => $sizeOf($p),
            'price' => (float) $p->price,
            'stock' => min((int) $p->available_stock, 50),
        ])->values();

        $firstInStock = $packData->firstWhere('stock', '>', 0)['id'] ?? null;
        $selected = (int) old('product_id', $firstInStock);

        $orn = '<svg viewBox="0 0 46 16" fill="currentColor" aria-hidden="true"><path d="M0 7h22v2H0z" opacity=".55"/><path d="M20 2l7 6-7 6h4l7-6-7-6zM29 2l7 6-7 6h4l7-6-7-6z"/><circle cx="43" cy="8" r="2.4"/></svg>';

        $why = [
            ['icon' => 'fa-solid fa-cow', 'text' => 'বিশ্বস্ত খামারের দুধ থেকে'],
            ['icon' => 'fa-solid fa-leaf', 'text' => '১০০% প্রাকৃতিক'],
            ['icon' => 'fa-solid fa-shield-halved', 'text' => 'নিরাপদ ও স্বাস্থ্যসম্মত'],
            ['icon' => 'fa-solid fa-bowl-food', 'text' => 'রান্নায় আনে অসাধারণ স্বাদ'],
        ];
    @endphp

    {{-- ===================== Hero ===================== --}}
    <section class="lp-hero">
        <div class="sf-wrap lp-hero-inner">
            <div>
                <p class="lp-kicker">Sattwik Foods<span>-এর</span></p>
                <h1 class="lp-headline">গাওয়া ঘি</h1>
                <span class="lp-ribbon">স্বাদে ও ঘ্রাণে অতুলনীয়</span>
                <ul class="lp-checks">
                    <li><i class="fa-solid fa-check"></i>বিশ্বস্ত খামারের দুধ থেকে প্রস্তুত</li>
                    <li><i class="fa-solid fa-check"></i>প্রাকৃতিক ঘ্রাণ ও সমৃদ্ধ স্বাদ</li>
                    <li><i class="fa-solid fa-check"></i>কোনো কৃত্রিম রং বা সংরক্ষক নয়</li>
                    <li><i class="fa-solid fa-check"></i>নিরাপদ ও স্বাস্থ্যসম্মত প্যাকেজিং</li>
                </ul>
                <div class="lp-hero-cta">
                    <a href="#order" class="sf-btn sf-btn-gold"><i class="fa-solid fa-cart-shopping"></i>এখনই অর্ডার করুন</a>
                    <a href="#packs" class="sf-btn sf-btn-outline-light">প্যাক দেখুন</a>
                </div>
            </div>
        </div>
        {{-- Phones: under the text. Desktop: absolutely placed on the right half. --}}
        <div class="lp-hero-pic">
            <img src="{{ asset('images/sattwik/landing-hero.webp') }}" alt="Sattwik Foods গাওয়া ঘি — ২৫০ ও ৫০০ গ্রাম জার" width="772" height="860" fetchpriority="high" decoding="async">
        </div>
    </section>

    {{-- ===================== Body: content left, order form right ===================== --}}
    <div x-data="gheeLanding({
            packs: @js($packData),
            selected: {{ $selected ?: 'null' }},
            qty: {{ max(1, (int) old('quantity', 1)) }},
            area: @js(old('delivery_area', 'inside')),
            fees: { inside: {{ (float) $areas['inside']['fee'] }}, outside: {{ (float) $areas['outside']['fee'] }} },
            freeFrom: {{ $freeThreshold ? (float) $freeThreshold : 'null' }},
            done: {{ session('landing_order') ? 'true' : 'false' }},
        })">
        <div class="sf-wrap lp-grid">

            {{-- ---------- Packs ---------- --}}
            <section id="packs" class="lp-area-packs scroll-mt-28">
                <h2 class="sf-title">
                    <span class="sf-title-orn">{!! $orn !!}</span>
                    পছন্দের প্যাক বেছে নিন
                    <span class="sf-title-orn is-right">{!! $orn !!}</span>
                </h2>

                @if ($packs->isEmpty())
                    <p class="py-8 text-center text-lg text-[var(--sf-ink-soft)]">শীঘ্রই নতুন প্যাক আসছে।</p>
                @else
                    <div class="lp-packs">
                        @foreach ($packs as $pack)
                            @php $inStock = $pack->available_stock > 0; @endphp
                            <article class="lp-pack" :class="selected === {{ $pack->id }} && 'is-selected'"
                                @click="if (! $event.target.closest('button, a, form')) choose({{ $pack->id }})"
                                data-product-card data-product-url="{{ route('products.show', $pack) }}">
                                <span class="lp-radio" aria-hidden="true"><i class="fa-solid fa-check" x-show="selected === {{ $pack->id }}"></i></span>
                                <div class="lp-pack-pic">
                                    <img src="{{ image_url($pack->main_image) }}" alt="{{ $pack->name }}" width="410" height="512" loading="lazy" decoding="async">
                                    @unless ($inStock)
                                        <span class="lp-stock-out">স্টক শেষ</span>
                                    @endunless
                                </div>
                                <div class="lp-pack-body">
                                    <h3 class="lp-pack-name">{{ $nameOf($pack) }}<br>{{ $sizeOf($pack) }}</h3>
                                    <p class="lp-pack-price">৳ {{ $bn($pack->price) }}</p>
                                    {{-- No cart here: the order form on this page takes the pack and quantity. --}}
                                    <div class="lp-pack-actions">
                                        <button type="button" class="sf-btn sf-btn-primary" @click="buyNow({{ $pack->id }})" @disabled(! $inStock)><i class="fa-solid fa-bag-shopping"></i>এখনই কিনুন</button>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- ---------- Order form (right column on desktop) ---------- --}}
            @php $placed = session('landing_order'); @endphp
            <aside id="order" class="lp-area-order">
                {{-- Thank-you box after an order from this page (the order is in Admin → Orders) --}}
                @if ($placed)
                    <div class="lp-order lp-done" x-show="done" role="status">
                        <div class="lp-order-head"><i class="fa-solid fa-circle-check"></i>অর্ডার সফল হয়েছে</div>
                        <div class="lp-order-body text-center">
                            <span class="lp-done-ico"><i class="fa-solid fa-check"></i></span>
                            <p class="sf-h2 !text-[24px]">ধন্যবাদ{{ filled($placed['name'] ?? null) ? ', '.$placed['name'] : '' }}!</p>
                            <p class="text-[16px] leading-relaxed text-[var(--sf-ink)]">আপনার অর্ডারটি আমরা পেয়েছি। আমাদের প্রতিনিধি শীঘ্রই
                                @if (filled($placed['phone'] ?? null)) <b>{{ $placed['phone'] }}</b> নম্বরে @endif
                                কল করে অর্ডার নিশ্চিত করবেন।</p>
                            @if (filled($placed['number'] ?? null))
                                <div class="lp-summary text-left">
                                    <div class="lp-summary-row !pt-0"><span>অর্ডার নম্বর</span><b class="tracking-wide">{{ $placed['number'] }}</b></div>
                                    @foreach ($placed['items'] ?? [] as $item)
                                        <div class="lp-summary-row"><span>{{ $item['name'] }}</span><span>× {{ $bn($item['qty']) }}</span></div>
                                    @endforeach
                                    <div class="lp-summary-row lp-summary-total"><span>সর্বমোট</span><span>৳ {{ $bn($placed['total']) }}</span></div>
                                </div>
                            @endif
                            <p class="lp-cod"><i class="fa-solid fa-money-bill-wave"></i><span>পণ্য হাতে পেয়ে মূল্য পরিশোধ করুন (Cash on Delivery)</span></p>
                            <button type="button" class="sf-btn sf-btn-ghost" @click="done = false"><i class="fa-solid fa-plus"></i>আরেকটি অর্ডার করুন</button>
                        </div>
                    </div>
                @endif

                <form action="{{ route('landing.order') }}" method="POST" class="lp-order" x-ref="orderForm" x-show="! done" @submit="submitting = true" novalidate>
                    @csrf
                    <div class="lp-order-head"><i class="fa-solid fa-cart-shopping"></i>এখনই অর্ডার করুন</div>

                    <div class="lp-order-body">
                        @if (session('error'))
                            <div class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[14.5px] text-red-700" role="alert">
                                <i class="fa-solid fa-triangle-exclamation mr-1"></i>{{ session('error') }}
                            </div>
                        @endif
                        @if ($errors->any())
                            <div class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[14.5px] text-red-700" role="alert">
                                <i class="fa-solid fa-triangle-exclamation mr-1"></i>দয়া করে লাল চিহ্নিত তথ্যগুলো ঠিক করুন।
                            </div>
                        @endif

                        <div>
                            <label for="lp-name" class="sf-label">আপনার নাম <em>*</em></label>
                            <input id="lp-name" x-ref="name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" placeholder="সম্পূর্ণ নাম লিখুন" class="sf-input">
                            @error('name') <p class="lp-field-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="lp-phone" class="sf-label">মোবাইল নম্বর <em>*</em></label>
                            <input id="lp-phone" type="tel" name="phone" value="{{ old('phone') }}" required maxlength="14" autocomplete="tel" inputmode="numeric" placeholder="01XXXXXXXXX" class="sf-input">
                            @error('phone') <p class="lp-field-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="lp-address" class="sf-label">ডেলিভারি ঠিকানা <em>*</em></label>
                            <textarea id="lp-address" name="address" rows="2" required maxlength="255" autocomplete="street-address" placeholder="বাসা, রোড, এলাকা, থানা, জেলা" class="sf-input resize-none">{{ old('address') }}</textarea>
                            @error('address') <p class="lp-field-error">{{ $message }}</p> @enderror
                        </div>

                        <fieldset>
                            <legend class="sf-label">প্যাক নির্বাচন করুন <em>*</em></legend>
                            @foreach ($packs as $pack)
                                @php $inStock = $pack->available_stock > 0; @endphp
                                <label class="lp-choice {{ $inStock ? '' : 'is-disabled' }}" :class="selected === {{ $pack->id }} && 'is-on'">
                                    <span class="flex items-center gap-2.5">
                                        <input type="radio" name="product_id" value="{{ $pack->id }}" x-model.number="selected" @change="clampQty()" @disabled(! $inStock)>
                                        {{ $sizeOf($pack) }}
                                    </span>
                                    <b>৳ {{ $bn($pack->price) }}</b>
                                </label>
                            @endforeach
                            @error('product_id') <p class="lp-field-error">{{ $message }}</p> @enderror
                        </fieldset>

                        <div class="flex items-center justify-between gap-3">
                            <span class="sf-label !mb-0">পরিমাণ</span>
                            <div class="lp-qty">
                                <button type="button" @click="qty = Math.max(1, qty - 1)" :disabled="qty <= 1" aria-label="কমান"><i class="fa-solid fa-minus"></i></button>
                                <input type="number" name="quantity" x-model.number="qty" @change="clampQty()" min="1" :max="maxQty" aria-label="পরিমাণ">
                                <button type="button" @click="qty = Math.min(maxQty, qty + 1)" :disabled="qty >= maxQty" aria-label="বাড়ান"><i class="fa-solid fa-plus"></i></button>
                            </div>
                        </div>
                        @error('quantity') <p class="lp-field-error -mt-2">{{ $message }}</p> @enderror

                        <fieldset>
                            <legend class="sf-label">ডেলিভারি এলাকা <em>*</em></legend>
                            @foreach (['inside', 'outside'] as $key)
                                <label class="lp-choice" :class="area === '{{ $key }}' && 'is-on'">
                                    <span class="flex items-center gap-2.5">
                                        <input type="radio" name="delivery_area" value="{{ $key }}" x-model="area">
                                        {{ $areas[$key]['label'] }}
                                    </span>
                                    <b>৳ {{ $bn($areas[$key]['fee']) }}</b>
                                </label>
                            @endforeach
                            @error('delivery_area') <p class="lp-field-error">{{ $message }}</p> @enderror
                        </fieldset>

                        <div class="lp-summary" aria-live="polite">
                            <p class="lp-summary-title">অর্ডার সারাংশ</p>
                            <div class="lp-summary-row"><span>পণ্যের মূল্য <span class="text-[var(--sf-ink-soft)]" x-show="qty > 1" x-text="'(' + bn(qty) + 'টি)'"></span></span><span x-text="'৳ ' + bn(subtotal)"></span></div>
                            <div class="lp-summary-row"><span>ডেলিভারি চার্জ</span><span x-text="fee ? '৳ ' + bn(fee) : 'ফ্রি'"></span></div>
                            <div class="lp-summary-row lp-summary-total"><span>সর্বমোট</span><span x-text="'৳ ' + bn(total)"></span></div>
                        </div>

                        @if ($codEnabled)
                            <button type="submit" class="lp-submit" :disabled="submitting || ! selected">
                                <i class="fa-solid fa-bag-shopping" x-show="! submitting"></i>
                                <i class="fa-solid fa-spinner fa-spin" x-show="submitting" x-cloak></i>
                                <span x-text="submitting ? 'অর্ডার হচ্ছে…' : 'অর্ডার নিশ্চিত করুন'">অর্ডার নিশ্চিত করুন</span>
                            </button>
                            <p class="lp-cod"><i class="fa-solid fa-money-bill-wave"></i><span>পণ্য হাতে পেয়ে মূল্য পরিশোধ করুন<br>(Cash on Delivery)</span></p>
                        @else
                            <a href="{{ route('checkout.index') }}" class="lp-submit">চেকআউট পেজে অর্ডার করুন</a>
                        @endif

                        <p class="text-center text-[12.5px] leading-relaxed text-[var(--sf-ink-soft)]">
                            অর্ডার নিশ্চিত করে আপনি আমাদের
                            <a href="{{ route('pages.show', 'terms-conditions') }}" class="underline hover:text-[var(--sf-red)]">শর্তাবলী</a> মেনে নিচ্ছেন।
                        </p>
                    </div>
                </form>
            </aside>

            {{-- ---------- Why ---------- --}}
            <section class="lp-area-why">
                <h2 class="sf-title">
                    <span class="sf-title-orn">{!! $orn !!}</span>
                    <span>কেন <span class="sf-latin">Sattwik Foods</span>-এর গাওয়া ঘি?</span>
                    <span class="sf-title-orn is-right">{!! $orn !!}</span>
                </h2>
                <div class="lp-why">
                    @foreach ($why as $item)
                        <div class="sf-why-card">
                            <span class="sf-why-ico"><i class="{{ $item['icon'] }}"></i></span>
                            <p class="sf-why-text">{{ $item['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- ---------- Uses ---------- --}}
            <section class="lp-area-uses">
                <h2 class="sf-title">
                    <span class="sf-title-orn">{!! $orn !!}</span>
                    প্রতিটি রান্নায় স্বাদের ছোঁয়া
                    <span class="sf-title-orn is-right">{!! $orn !!}</span>
                </h2>
                <div class="sf-uses !max-w-none">
                    <figure class="sf-use">
                        <img src="{{ asset('images/sattwik/food-biryani.webp') }}" alt="পোলাও ও বিরিয়ানি" loading="lazy" decoding="async">
                        <figcaption class="sf-use-label">পোলাও ও বিরিয়ানি</figcaption>
                    </figure>
                    <figure class="sf-use">
                        <img src="{{ asset('images/sattwik/food-halwa.webp') }}" alt="মিষ্টান্ন ও হালুয়া" loading="lazy" decoding="async">
                        <figcaption class="sf-use-label">মিষ্টান্ন ও হালুয়া</figcaption>
                    </figure>
                </div>
            </section>
        </div>
    </div>

    <script>
        function gheeLanding(cfg) {
            const digits = '০১২৩৪৫৬৭৮৯';
            return {
                ...cfg,
                submitting: false,
                bn(n) {
                    return Math.round(n).toLocaleString('en-US').replace(/\d/g, d => digits[d]);
                },
                get pack() { return this.packs.find(p => p.id === this.selected) || null; },
                get maxQty() { return this.pack ? Math.max(1, this.pack.stock) : 1; },
                get subtotal() { return this.pack ? this.pack.price * this.qty : 0; },
                get fee() {
                    if (! this.pack) return 0;
                    if (this.freeFrom && this.subtotal >= this.freeFrom) return 0;
                    return this.fees[this.area] ?? 0;
                },
                get total() { return this.subtotal + this.fee; },
                clampQty() {
                    const n = parseInt(this.qty, 10);
                    this.qty = Math.min(this.maxQty, Math.max(1, isNaN(n) ? 1 : n));
                },
                choose(id) {
                    const p = this.packs.find(x => x.id === id);
                    if (! p || p.stock < 1) return;
                    this.selected = id;
                    this.clampQty();
                },
                buyNow(id) {
                    this.done = false; // after an order the thank-you box is showing — bring the form back
                    this.choose(id);
                    this.$nextTick(() => {
                        document.getElementById('order').scrollIntoView({ behavior: 'smooth', block: 'start' });
                        // Focus the name box; if the smooth scroll didn't run, focusing scrolls to it.
                        setTimeout(() => {
                            const name = this.$refs.name;
                            if (! name) return;
                            const r = name.getBoundingClientRect();
                            name.focus({ preventScroll: r.top >= 0 && r.bottom <= window.innerHeight });
                        }, 500);
                    });
                },
            };
        }
    </script>

    @if ($errors->any() || session('error') || session('landing_order'))
        <script>document.addEventListener('DOMContentLoaded', () => document.getElementById('order')?.scrollIntoView({ block: 'start' }));</script>
    @endif
</x-layout>
