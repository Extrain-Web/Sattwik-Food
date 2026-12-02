<x-admin-layout title="Payment Methods - Sattwik Foods Admin">
    @php
        $input = 'w-full rounded-xl border border-gray-200 bg-gray-50/40 px-4 py-2.5 text-xs text-gray-900 focus:border-brand-orange focus:bg-white focus:outline-none';
        $isOn = fn (string $field, bool $saved) => old($field, $saved ? '1' : '0') == '1';
        $cod = $methods['cod'];
        $pp = $methods['piprapay'];
        $ppKeyAvailable = $piprapayKeySaved || $piprapayEnvKey;
        $activeCount = collect(\App\Support\PaymentMethods::ALL)->filter(fn ($m) => \App\Support\PaymentMethods::isAvailable($m))->count();
    @endphp

    <div class="mb-4">
        <a href="{{ route('admin.settings.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-brand-orange transition cursor-pointer">
            <i class="fa-solid fa-arrow-left"></i> Back to Settings
        </a>
    </div>

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between pb-6 border-b border-gray-100">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="font-serif text-2xl font-bold text-gray-900">Payment Methods</h1>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    {{ $activeCount }} active at checkout
                </span>
            </div>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                Choose how customers can pay at checkout. চেকআউটে কোন কোন পেমেন্ট অপশন দেখাবে তা এখান থেকে চালু / বন্ধ করুন।
            </p>
        </div>
        <button type="submit" form="paymentMethodsForm"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-orange px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-brand-navy transition cursor-pointer">
            <i class="fa-solid fa-floppy-disk"></i>
            <span>Save Payment Methods</span>
        </button>
    </div>

    @if ($errors->any())
        <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700 shadow-2xs">
            <div class="flex items-center gap-2 font-semibold">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>Please check the following errors:</span>
            </div>
            <ul class="mt-1.5 list-inside list-disc text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
        <form id="paymentMethodsForm" action="{{ route('admin.payment-methods.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Cash on Delivery --}}
            <div class="rounded-2xl border border-gray-200/80 bg-white shadow-2xs overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-gray-100 bg-gradient-to-r from-green-50/60 to-transparent px-6 py-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-green-600 text-white shadow-2xs">
                            <i class="fa-solid fa-money-bill-wave text-base"></i>
                        </span>
                        <div>
                            <h2 class="font-bold text-gray-900 text-base">Cash on Delivery</h2>
                            <p class="text-xs text-gray-500">Customer pays the rider when the parcel arrives</p>
                        </div>
                    </div>
                    @include('admin.payment-methods.partials.switch', ['name' => 'cod_enabled', 'checked' => $isOn('cod_enabled', $cod['enabled']), 'color' => 'peer-checked:bg-green-600'])
                </div>
                <div class="p-6">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Note shown at checkout</label>
                    <input type="text" name="cod_note" maxlength="300" value="{{ old('cod_note', $cod['note']) }}"
                        placeholder="Pay the rider when you receive the parcel." class="mt-1.5 {{ $input }}">
                    @error('cod_note') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- bKash / Nagad / Rocket --}}
            @foreach (\App\Support\PaymentMethods::MANUAL as $m)
                @php $c = $methods[$m]; @endphp
                <div class="rounded-2xl border border-gray-200/80 bg-white shadow-2xs overflow-hidden">
                    <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-6 py-4" style="background: linear-gradient(to right, {{ $c['color'] }}12, transparent);">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl text-sm font-extrabold text-white shadow-2xs" style="background-color: {{ $c['color'] }}">{{ $c['badge'] }}</span>
                            <div>
                                <h2 class="font-bold text-gray-900 text-base">{{ $c['label'] }} <span class="font-normal text-gray-400">(Send Money)</span></h2>
                                <p class="text-xs text-gray-500">Customer sends money to your number and enters the Transaction ID. You verify it on the order page.</p>
                            </div>
                        </div>
                        @include('admin.payment-methods.partials.switch', ['name' => "{$m}_enabled", 'checked' => $isOn("{$m}_enabled", $c['enabled']), 'color' => 'peer-checked:bg-brand-orange'])
                    </div>
                    <div class="grid gap-5 p-6 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">{{ $c['label'] }} account number</label>
                            <input type="text" name="{{ $m }}_number" inputmode="numeric" maxlength="14" value="{{ old("{$m}_number", $c['number']) }}"
                                placeholder="{{ $m === 'rocket' ? '01XXXXXXXXXX' : '01XXXXXXXXX' }}" class="mt-1.5 font-mono {{ $input }}">
                            @error("{$m}_number") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            @if ($m === 'rocket')
                                <p class="mt-1 text-[11px] text-gray-500">Rocket numbers have 12 digits (mobile number + 1 digit).</p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Account type</label>
                            @php $type = old("{$m}_type", $c['type']); @endphp
                            <select name="{{ $m }}_type" class="mt-1.5 {{ $input }}">
                                @foreach (\App\Support\PaymentMethods::ACCOUNT_TYPES as $value => $label)
                                    <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Instructions for the customer</label>
                            <textarea name="{{ $m }}_instructions" rows="5" maxlength="2000" class="mt-1.5 leading-relaxed {{ $input }}">{{ old("{$m}_instructions", $c['instructions']) }}</textarea>
                            <p class="mt-1 text-[11px] text-gray-500">
                                <code>{number}</code> becomes your account number and <code>{amount}</code> the amount to send. Leave empty to use the default text.
                            </p>
                            @error("{$m}_instructions") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            @endforeach

            {{-- Amount for manual wallets --}}
            <div class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-2xs space-y-4">
                <div class="flex items-center gap-3 border-b border-gray-100 pb-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-500 text-white shadow-2xs">
                        <i class="fa-solid fa-scale-balanced text-base"></i>
                    </span>
                    <div>
                        <h2 class="font-bold text-gray-900 text-base">How much do bKash / Nagad / Rocket customers pay now?</h2>
                        <p class="text-xs text-gray-500">Applies to all three mobile-banking methods.</p>
                    </div>
                </div>
                @php $mode = old('manual_amount', $amountMode); @endphp
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (\App\Support\PaymentMethods::AMOUNT_MODES as $value => $label)
                        <label class="flex items-start gap-3 rounded-xl border border-gray-100 p-3 hover:bg-gray-50/80 cursor-pointer transition">
                            <input type="radio" name="manual_amount" value="{{ $value }}" @checked($mode === $value) class="mt-0.5 border-gray-300 text-brand-orange focus:ring-brand-orange">
                            <span>
                                <span class="block text-xs font-bold text-gray-900">{{ $label }}</span>
                                <span class="block text-[11px] text-gray-500">
                                    {{ $value === 'full' ? 'The whole order total is paid before delivery. সম্পূর্ণ টাকা অগ্রিম।' : 'Only the delivery charge is paid in advance, the rest is paid to the rider. শুধু ডেলিভারি চার্জ অগ্রিম। Free-delivery orders pay the full amount.' }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- PipraPay --}}
            <div class="rounded-2xl border border-gray-200/80 bg-white shadow-2xs overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-gray-100 bg-gradient-to-r from-sky-50/60 to-transparent px-6 py-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-600 text-white shadow-2xs">
                            <i class="fa-solid fa-credit-card text-base"></i>
                        </span>
                        <div>
                            <h2 class="font-bold text-gray-900 text-base">Online Payment (PipraPay)</h2>
                            <p class="text-xs text-gray-500">Automatic bKash, Nagad, Rocket &amp; card payments through the PipraPay gateway</p>
                        </div>
                    </div>
                    @include('admin.payment-methods.partials.switch', ['name' => 'piprapay_enabled', 'checked' => $isOn('piprapay_enabled', $pp['enabled'] && $pp['configured']), 'color' => 'peer-checked:bg-sky-600'])
                </div>
                <div class="grid gap-5 p-6 sm:grid-cols-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">API key</label>
                            @if ($piprapayKeySaved)
                                <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                                    <i class="fa-solid fa-circle-check text-[10px]"></i> Saved
                                </span>
                            @elseif ($piprapayEnvKey)
                                <span class="inline-flex items-center gap-1 rounded-full border border-gray-200 bg-gray-50 px-2 py-0.5 text-[11px] font-semibold text-gray-600">From .env</span>
                            @endif
                        </div>
                        <input type="password" name="piprapay_api_key" value="" autocomplete="new-password"
                            placeholder="{{ $piprapayKeySaved ? '•••••••••• (leave blank to keep)' : 'Paste your PipraPay API key' }}" class="mt-1.5 font-mono {{ $input }}">
                        @if ($piprapayKeySaved)
                            <label class="mt-2 inline-flex items-center gap-2 text-xs text-gray-600">
                                <input type="checkbox" name="clear_piprapay_api_key" value="1" class="rounded border-gray-300 text-brand-orange focus:ring-brand-orange">
                                Remove saved key
                            </label>
                        @endif
                        @error('piprapay_api_key') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Base URL</label>
                        <input type="url" name="piprapay_base_url" value="{{ old('piprapay_base_url', $piprapayBaseUrl) }}"
                            placeholder="{{ $piprapayEnvUrl ?: 'https://sandbox.piprapay.com' }}" class="mt-1.5 font-mono {{ $input }}">
                        <p class="mt-1 text-[11px] text-gray-500">Leave empty to use {{ $piprapayEnvUrl ? $piprapayEnvUrl.' (from .env)' : 'the .env value' }}.</p>
                        @error('piprapay_base_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    @if (! $ppKeyAvailable)
                        <p class="sm:col-span-2 rounded-xl bg-amber-50 px-4 py-3 text-[11px] text-amber-800">
                            <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                            No API key yet, so online payment stays hidden at checkout. API key না দিলে অনলাইন পেমেন্ট চেকআউটে দেখাবে না।
                        </p>
                    @endif
                </div>
            </div>

            <div class="flex flex-col gap-3 rounded-2xl border border-gray-200/80 bg-white p-5 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-gray-500">At least one method must stay switched on. Changes apply to the checkout immediately.</p>
                <button type="submit" class="rounded-xl bg-brand-orange px-6 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-brand-navy transition cursor-pointer">
                    Save Payment Methods
                </button>
            </div>
        </form>

        {{-- Sidebar help --}}
        <div class="space-y-6">
            <div class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-2xs space-y-4">
                <h3 class="font-bold text-gray-900 text-xs uppercase tracking-wider">
                    <i class="fa-solid fa-list-check text-emerald-500 mr-1.5"></i> কিভাবে কাজ করে
                </h3>
                <ol class="list-decimal space-y-2.5 pl-4 text-xs leading-relaxed text-gray-600">
                    <li>bKash / Nagad / Rocket চালু করে আপনার নম্বর দিন এবং Save করুন।</li>
                    <li>কাস্টমার চেকআউটে নম্বরটি দেখে Send Money করবে, তারপর তার নম্বর ও Transaction ID লিখে অর্ডার দেবে।</li>
                    <li>Orders পেজে অর্ডার খুলে আপনার অ্যাপে TrxID মিলিয়ে <b>Mark as Paid</b> অথবা <b>Reject</b> চাপুন।</li>
                </ol>
                <p class="border-t border-gray-100 pt-3 text-[11px] leading-relaxed text-gray-500">
                    Turn a method on, enter your number and save. Customers send money, then enter their number and the Transaction ID. Open the order, match the TrxID in your app and click Mark as Paid or Reject.
                </p>
            </div>
        </div>
    </div>
</x-admin-layout>
