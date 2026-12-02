<x-layout title="Apply for Wholesale - Sattwik Foods" description="Buy authentic USA & Korean beauty products and trendy gadgets in bulk from Sattwik Foods. Send a wholesale request and our team will contact you.">
    @php
        $inputClass = 'w-full rounded-[10px] border border-gray-200 bg-white px-4 py-3 text-sm text-gray-800 placeholder-gray-400 transition focus:border-[var(--color-primary)] focus:outline-none focus:ring-4 focus:ring-[rgba(var(--color-primary-rgb),0.10)]';
        $labelClass = 'mb-1.5 block text-[13px] font-semibold text-gray-700';
    @endphp

    <div class="relative isolate"
        style="background:radial-gradient(60% 50% at 90% -5%, rgba(250, 204, 21, 0.06), transparent 70%),linear-gradient(180deg, #FFFFFF 0%, #FFFEF9 55%, #FFFCF2 100%)">

        {{-- ============ Hero ============ --}}
        <section class="shell-c pt-6 sm:pt-8">
            <div class="cta-band px-6 py-10 sm:px-10 sm:py-12">
                <div class="relative grid gap-8 lg:grid-cols-[1.3fr_1fr] lg:items-center">
                    <div>
                        <nav class="mb-4 flex items-center gap-2 text-xs text-white/50">
                            <a href="{{ route('home') }}" wire:navigate class="hover:text-white">Home</a>
                            <span>/</span>
                            <a href="{{ route('wholesale') }}" wire:navigate class="hover:text-white">Wholesale</a>
                            <span>/</span>
                            <span class="text-white/80">Apply</span>
                        </nav>
                        <span class="cta-eyebrow"><i></i>Sattwik Foods Wholesale</span>
                        <h1 class="cta-h mt-3 sm:text-[34px]">Buy in bulk — authentic products,<br class="hidden sm:block"> wholesale prices.</h1>
                        <p class="cta-p max-w-xl">
                            100% original skincare, beauty and gadgets imported directly from the USA &amp; South Korea.
                            Send us your requirement and our wholesale team will contact you with the best price.
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ([
                            ['fa-tags', 'Special bulk pricing'],
                            ['fa-shield-halved', '100% authentic stock'],
                            ['fa-truck-fast', 'Nationwide delivery'],
                            ['fa-headset', 'Dedicated support'],
                        ] as [$icon, $text])
                            <div class="flex items-center gap-3 rounded-[14px] bg-white/[0.06] p-3.5 ring-1 ring-white/10">
                                <span class="svc-ico !h-10 !w-10 !rounded-[12px]"><i class="fa-solid {{ $icon }} text-sm"></i></span>
                                <span class="text-[13px] font-semibold leading-snug text-white">{{ $text }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- ============ Form ============ --}}
        <section class="shell-c py-8 sm:py-12">
            <div class="mx-auto max-w-4xl">
                @if (session('wholesale_sent'))
                    <div class="rounded-[20px] bg-white p-8 text-center shadow-sm ring-1 ring-gray-100 sm:p-12">
                        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                            <i class="fa-solid fa-circle-check text-3xl"></i>
                        </span>
                        <h2 class="mt-5 text-2xl font-bold text-gray-900">Request received — thank you!</h2>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-gray-500">
                            Our wholesale team will review your application within 24 hours. Once it is approved, sign in with your email and password to see wholesale prices and order.
                        </p>
                        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                            <a href="{{ route('wholesale') }}" wire:navigate class="cta-primary">Browse wholesale products <i class="fa-solid fa-arrow-right text-xs"></i></a>
                            @guest
                                <a href="{{ route('wholesale.login') }}" wire:navigate class="fs-seeall">Wholesale sign in</a>
                            @endguest
                        </div>
                    </div>
                @else
                    <div class="mb-6 text-center">
                        <div class="mb-3 flex items-center justify-center gap-2.5">
                            <span class="h-5 w-[3px] rounded-full" style="background: var(--color-primary)"></span>
                            <h2 class="text-xl font-extrabold tracking-tight text-gray-900 sm:text-2xl">Wholesale Request Form</h2>
                        </div>
                        <p class="text-sm text-gray-500">Fill in your details — fields marked <span class="text-red-500">*</span> are required.</p>
                        @guest
                            <p class="mt-1 text-sm text-gray-500">Already approved? <a href="{{ route('wholesale.login') }}" wire:navigate class="font-semibold text-[var(--color-primary)] hover:underline">Sign in here</a></p>
                        @endguest
                    </div>

                    @auth
                        @unless (auth()->user()->isWholesaler() || auth()->user()->isStaff())
                            {{-- The wholesale sign-in page is for guests, so explain the way forward here. --}}
                            <div class="mb-5 flex flex-col gap-3 rounded-[12px] border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 sm:flex-row sm:items-center sm:justify-between">
                                <p>
                                    @if (auth()->user()->role === 'wholesaler_suspended')
                                        You're signed in as <b>{{ auth()->user()->name }}</b>. Your wholesale access is paused — to re-apply, use this account's email and current password below.
                                    @else
                                        You're signed in as <b>{{ auth()->user()->name }}</b> with a retail customer account. Sign out to log in as a wholesaler, or apply below with a <b>different email</b>.
                                    @endif
                                </p>
                                <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                                    @csrf
                                    <button type="submit" class="cursor-pointer font-semibold underline underline-offset-4">Sign out</button>
                                </form>
                            </div>
                        @endunless
                    @endauth

                    @if ($errors->any())
                        <div class="mb-5 rounded-[12px] border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
                            <p class="font-semibold">Please check the form:</p>
                            <ul class="mt-1 list-inside list-disc">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('wholesale.store') }}" method="POST" enctype="multipart/form-data" class="rounded-[20px] bg-white p-5 shadow-[0_18px_40px_-28px_rgba(15,23,42,0.45)] ring-1 ring-gray-100 sm:p-8">
                        @csrf
                        {{-- spam trap --}}
                        <input type="text" name="hp_contact" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                        {{-- Contact --}}
                        <p class="mb-4 flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.18em] text-gray-400">
                            <i class="fa-regular fa-user text-[var(--color-primary)]"></i> Your details
                        </p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="ws-name" class="{{ $labelClass }}">Full name <span class="text-red-500">*</span></label>
                                <input id="ws-name" type="text" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="Your full name" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="ws-email" class="{{ $labelClass }}">Email <span class="text-red-500">*</span> <span class="font-normal text-gray-400">(used to sign in)</span></label>
                                <input id="ws-email" type="email" name="email" value="{{ old('email') }}" required maxlength="150" autocomplete="email" placeholder="you@company.com" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="ws-phone" class="{{ $labelClass }}">Phone number <span class="text-red-500">*</span></label>
                                <input id="ws-phone" type="tel" name="phone" value="{{ old('phone') }}" required maxlength="20" placeholder="01XXXXXXXXX" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="ws-whatsapp" class="{{ $labelClass }}">WhatsApp number</label>
                                <input id="ws-whatsapp" type="tel" name="whatsapp" value="{{ old('whatsapp') }}" maxlength="20" placeholder="01XXXXXXXXX (if different)" class="{{ $inputClass }}">
                            </div>
                        </div>

                        {{-- Login password --}}
                        <p class="mb-4 mt-8 flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.18em] text-gray-400">
                            <i class="fa-solid fa-lock text-[var(--color-primary)]"></i> Your wholesale login
                        </p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="ws-password" class="{{ $labelClass }}">Password <span class="text-red-500">*</span></label>
                                <input id="ws-password" type="password" name="password" required minlength="8" maxlength="100" autocomplete="new-password" placeholder="At least 8 characters" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="ws-password2" class="{{ $labelClass }}">Confirm password <span class="text-red-500">*</span></label>
                                <input id="ws-password2" type="password" name="password_confirmation" required minlength="8" maxlength="100" autocomplete="new-password" placeholder="Type the password again" class="{{ $inputClass }}">
                            </div>
                        </div>
                        <p class="mt-2 flex items-start gap-2 text-xs text-gray-400">
                            <i class="fa-solid fa-circle-info mt-0.5"></i> After we approve your application, sign in with this email and password to see wholesale prices and place orders.
                        </p>

                        {{-- Business --}}
                        <p class="mb-4 mt-8 flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.18em] text-gray-400">
                            <i class="fa-solid fa-store text-[var(--color-primary)]"></i> Your business
                        </p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="ws-company" class="{{ $labelClass }}">Company / shop name <span class="text-red-500">*</span></label>
                                <input id="ws-company" type="text" name="company_name" value="{{ old('company_name') }}" required maxlength="150" placeholder="e.g. Beauty Point BD" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="ws-website" class="{{ $labelClass }}">Website <span class="font-normal text-gray-400">(optional)</span></label>
                                <input id="ws-website" type="text" name="website" value="{{ old('website') }}" maxlength="255" inputmode="url" placeholder="e.g. www.yourshop.com" class="{{ $inputClass }}">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="ws-city" class="{{ $labelClass }}">City / district</label>
                                <input id="ws-city" type="text" name="city" value="{{ old('city') }}" maxlength="100" placeholder="e.g. Dhaka" class="{{ $inputClass }}">
                            </div>
                        </div>

                        {{-- Trade licence upload --}}
                        <div class="mt-6">
                            <span class="{{ $labelClass }}">Company trade licence <span class="font-normal text-gray-400">(optional)</span></span>
                            <label id="ws-license-drop" for="ws-license"
                                class="group flex cursor-pointer flex-col items-center justify-center gap-2 rounded-[14px] border-2 border-dashed px-4 py-7 text-center transition hover:border-[var(--color-primary)] hover:bg-[var(--color-primary-lightest)] {{ $errors->has('trade_license') ? 'border-red-300 bg-red-50/40' : 'border-gray-200 bg-gray-50/60' }}">
                                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-white text-[var(--color-primary)] shadow-sm ring-1 ring-gray-100 transition group-hover:scale-105">
                                    <i class="fa-solid fa-cloud-arrow-up text-lg"></i>
                                </span>
                                <span class="text-sm font-semibold text-gray-700">Click to upload <span class="font-normal text-gray-500">or drag &amp; drop your file here</span></span>
                                <span class="text-xs text-gray-400">PNG, JPG, JPEG or PDF · max 5 MB</span>
                            </label>
                            <input id="ws-license" type="file" name="trade_license" accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf" class="sr-only">

                            <div id="ws-license-file" class="mt-3 hidden items-center gap-3 rounded-[12px] border border-gray-200 bg-white px-4 py-3">
                                <span id="ws-license-icon" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-[var(--color-primary-lightest)] text-[var(--color-primary)]">
                                    <i class="fa-regular fa-file-lines"></i>
                                </span>
                                <span class="min-w-0 flex-1 text-left">
                                    <span id="ws-license-name" class="block truncate text-sm font-semibold text-gray-800"></span>
                                    <span id="ws-license-size" class="block text-xs text-gray-400"></span>
                                </span>
                                <button type="button" id="ws-license-remove" title="Remove file" aria-label="Remove file"
                                    class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-gray-400 transition hover:bg-red-50 hover:text-red-500">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                            <p id="ws-license-error" class="mt-2 hidden text-xs font-medium text-red-500"></p>
                        </div>

                        {{-- Message --}}
                        <div class="mt-8">
                            <label for="ws-message" class="{{ $labelClass }}">Your requirement</label>
                            <textarea id="ws-message" name="message" rows="5" maxlength="2000" placeholder="Tell us which products, brands or quantities you need, delivery timeline, etc." class="{{ $inputClass }} resize-y">{{ old('message') }}</textarea>
                        </div>

                        <div class="mt-7 flex flex-col-reverse items-center gap-4 sm:flex-row sm:justify-between">
                            <p class="flex items-center gap-2 text-xs text-gray-400">
                                <i class="fa-solid fa-lock"></i> Your information is kept private and used only to contact you.
                            </p>
                            <button type="submit" class="cta-primary w-full cursor-pointer sm:w-auto">
                                <i class="fa-solid fa-paper-plane"></i> Send wholesale request
                            </button>
                        </div>
                    </form>

                    <script>
                        (function () {
                            var input = document.getElementById('ws-license');
                            var drop = document.getElementById('ws-license-drop');
                            var box = document.getElementById('ws-license-file');
                            var err = document.getElementById('ws-license-error');
                            if (!input || !drop) return;
                            var MAX = 5 * 1024 * 1024, OK = /\.(png|jpe?g|pdf)$/i;

                            function size(b) { return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
                            function showError(msg) { err.textContent = msg; err.classList.toggle('hidden', !msg); }
                            function render() {
                                var f = input.files && input.files[0];
                                showError('');
                                if (!f) { box.classList.add('hidden'); box.classList.remove('flex'); drop.classList.remove('hidden'); return; }
                                if (!OK.test(f.name)) { input.value = ''; render(); return showError('Please choose a PNG, JPG/JPEG or PDF file.'); }
                                if (f.size > MAX) { input.value = ''; render(); return showError('This file is larger than 5 MB.'); }
                                document.getElementById('ws-license-name').textContent = f.name;
                                document.getElementById('ws-license-size').textContent = size(f.size) + ' · ready to send';
                                document.getElementById('ws-license-icon').innerHTML = /\.pdf$/i.test(f.name)
                                    ? '<i class="fa-regular fa-file-pdf"></i>' : '<i class="fa-regular fa-file-image"></i>';
                                box.classList.remove('hidden'); box.classList.add('flex'); drop.classList.add('hidden');
                            }
                            input.addEventListener('change', render);
                            document.getElementById('ws-license-remove').addEventListener('click', function () { input.value = ''; render(); });
                            ['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('border-[var(--color-primary)]'); }); });
                            ['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.remove('border-[var(--color-primary)]'); }); });
                            drop.addEventListener('drop', function (e) {
                                if (e.dataTransfer && e.dataTransfer.files.length) { input.files = e.dataTransfer.files; render(); }
                            });
                        })();
                    </script>
                @endif
            </div>
        </section>
    </div>
</x-layout>
