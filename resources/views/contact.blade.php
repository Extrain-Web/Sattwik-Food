<x-layout
    title="যোগাযোগ | Sattwik Foods"
    description="Sattwik Foods-এর সাথে যোগাযোগ করুন — অর্ডার, ডেলিভারি বা যেকোনো প্রশ্নে কল, WhatsApp বা মেসেজ পাঠান।"
>
    @php
        // All contact details come from Admin → Settings / Contact Page.
        $cs = $settings;
        $val = fn (string $key, ?string $default = null) => filled($cs[$key] ?? null) ? $cs[$key] : $default;

        $phone = $val('contact_phone');
        $tel = $phone ? preg_replace('/[^\d+]/', '', $phone) : null;
        $phone2 = $val('contact_phone_2');
        $waRaw = $val('quick_whatsapp_number', $phone);
        $wa = $waRaw ? preg_replace('/\D+/', '', $waRaw) : null;
        $wa = $wa && str_starts_with($wa, '0') ? '88'.$wa : $wa;
        $email = $val('contact_email');
        $address = $val('contact_address');
        $hours = $val('contact_hours');
        $map = $val('contact_map_embed');
    @endphp

    {{-- ===================== Title band ===================== --}}
    <section class="sf-page-hero">
        <div class="sf-wrap">
            <nav class="sf-crumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">হোম</a><i class="fa-solid fa-angle-right text-[10px]"></i><span>যোগাযোগ</span>
            </nav>
            <h1 class="sf-page-title">{{ $val('contact_hero_title', 'আমাদের সাথে যোগাযোগ করুন') }}</h1>
            @if ($val('contact_hero_subtitle'))
                <p class="sf-page-sub">{{ $val('contact_hero_subtitle') }}</p>
            @endif
            <span class="sf-gold-line"></span>
        </div>
    </section>

    <section class="sf-sec">
        <div class="sf-wrap sf-contact">
            {{-- ===================== Contact details ===================== --}}
            <div>
                <h2 class="sf-h2">সরাসরি কথা বলুন</h2>
                <p class="mt-2 text-[16px] leading-relaxed text-[var(--sf-ink-soft)]">অর্ডার করতে বা যেকোনো তথ্য জানতে নিচের যেকোনো মাধ্যমে আমাদের সাথে যোগাযোগ করুন।</p>

                <div class="sf-cinfo mt-6">
                    @if ($phone)
                        <a href="tel:{{ $tel }}" class="sf-cinfo-item">
                            <span class="sf-cinfo-ico"><i class="fa-solid fa-phone"></i></span>
                            <span>
                                <span class="sf-cinfo-label block">ফোন করুন</span>
                                <span class="sf-cinfo-value block">{{ $phone }}</span>
                                @if ($phone2)
                                    <span class="sf-cinfo-value block">{{ $phone2 }}</span>
                                @endif
                            </span>
                        </a>
                    @endif

                    @if ($wa)
                        <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="sf-cinfo-item">
                            <span class="sf-cinfo-ico is-wa"><i class="fa-brands fa-whatsapp text-[24px]"></i></span>
                            <span>
                                <span class="sf-cinfo-label block">WhatsApp-এ মেসেজ দিন</span>
                                <span class="sf-cinfo-value block">{{ $waRaw }}</span>
                            </span>
                        </a>
                    @endif

                    @if ($email)
                        <a href="mailto:{{ $email }}" class="sf-cinfo-item">
                            <span class="sf-cinfo-ico"><i class="fa-solid fa-envelope"></i></span>
                            <span>
                                <span class="sf-cinfo-label block">ইমেইল</span>
                                <span class="sf-cinfo-value block">{{ $email }}</span>
                            </span>
                        </a>
                    @endif

                    @if ($address)
                        <div class="sf-cinfo-item">
                            <span class="sf-cinfo-ico"><i class="fa-solid fa-location-dot"></i></span>
                            <span>
                                <span class="sf-cinfo-label block">ঠিকানা</span>
                                <span class="sf-cinfo-value block">{{ $address }}</span>
                            </span>
                        </div>
                    @endif

                    @if ($hours)
                        <div class="sf-cinfo-item">
                            <span class="sf-cinfo-ico"><i class="fa-solid fa-clock"></i></span>
                            <span>
                                <span class="sf-cinfo-label block">যোগাযোগের সময়</span>
                                <span class="sf-cinfo-value block">{{ $hours }}</span>
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- ===================== Message form ===================== --}}
            <div class="sf-card p-5 sm:p-8">
                <h2 class="sf-h2">মেসেজ পাঠান</h2>
                <p class="mt-1 text-[15px] text-[var(--sf-ink-soft)]">ফর্মটি পূরণ করুন, আমরা দ্রুত আপনার সাথে যোগাযোগ করব।</p>

                @if (session('status'))
                    <div class="mt-5 flex items-center gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-[15px] text-green-700" role="status">
                        <i class="fa-solid fa-circle-check text-green-600"></i>{{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[15px] text-red-700" role="alert">
                        <p class="font-semibold"><i class="fa-solid fa-triangle-exclamation mr-1"></i>দয়া করে নিচের তথ্যগুলো ঠিক করুন:</p>
                        <ul class="mt-1 list-inside list-disc text-[14px]">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('contact.store') }}" method="POST" class="mt-6 space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="c-name" class="sf-label">আপনার নাম <em>*</em></label>
                            <input id="c-name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" placeholder="সম্পূর্ণ নাম লিখুন" class="sf-input">
                        </div>
                        <div>
                            <label for="c-phone" class="sf-label">মোবাইল নম্বর</label>
                            <input id="c-phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel" inputmode="tel" placeholder="01XXXXXXXXX" class="sf-input">
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="c-email" class="sf-label">ইমেইল <span class="font-normal text-[var(--sf-ink-soft)]">(ঐচ্ছিক)</span></label>
                            <input id="c-email" type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" placeholder="example@email.com" class="sf-input">
                        </div>
                        <div>
                            <label for="c-subject" class="sf-label">বিষয়</label>
                            <input id="c-subject" type="text" name="subject" value="{{ old('subject') }}" maxlength="255" placeholder="যেমন: অর্ডার, ডেলিভারি" class="sf-input">
                        </div>
                    </div>
                    <div>
                        <label for="c-message" class="sf-label">আপনার মেসেজ <em>*</em></label>
                        <textarea id="c-message" name="message" rows="5" required maxlength="5000" placeholder="এখানে লিখুন…" class="sf-input resize-y">{{ old('message') }}</textarea>
                    </div>
                    <button type="submit" class="sf-btn sf-btn-primary !py-3.5 !text-[17px]">
                        <i class="fa-solid fa-paper-plane"></i>মেসেজ পাঠান
                    </button>
                </form>
            </div>
        </div>

        {{-- Map (Admin → Contact Page → Map Embed Code; admin-only input) --}}
        @if ($map)
            <div class="sf-wrap mt-10">
                <div class="sf-card sf-map overflow-hidden">{!! $map !!}</div>
            </div>
        @endif
    </section>
</x-layout>
