<x-admin-layout title="Delivery Charge - Sattwik Foods Admin">
    <div class="mb-4">
        <a href="{{ route('admin.settings.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-brand-orange transition cursor-pointer">
            <i class="fa-solid fa-arrow-left"></i> Back to Settings
        </a>
    </div>
    <h1 class="font-serif text-2xl font-bold">Delivery Charge</h1>
    <p class="mt-1 text-sm text-brand-navy/60">Set the delivery rate per area and the order value that earns free delivery.</p>

    @if ($errors->any())
        <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.delivery.update') }}" method="POST" class="mt-6 max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        <div class="space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-brand-navy/5">
            <h2 class="font-serif text-lg font-bold">Delivery Areas</h2>

            <div class="grid gap-5 sm:grid-cols-[1fr_180px]">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Area 1 Name</label>
                    <input type="text" name="shipping_inside_label" value="{{ old('shipping_inside_label', $settings['shipping_inside_label'] ?? 'Inside Dhaka') }}"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Charge (৳) <span class="text-red-500">*</span></label>
                    <input type="number" step="1" min="0" name="shipping_inside_fee" required
                        value="{{ old('shipping_inside_fee', $settings['shipping_inside_fee'] ?? 60) }}"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Area 2 Name</label>
                    <input type="text" name="shipping_outside_label" value="{{ old('shipping_outside_label', $settings['shipping_outside_label'] ?? 'Outside Dhaka') }}"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Charge (৳) <span class="text-red-500">*</span></label>
                    <input type="number" step="1" min="0" name="shipping_outside_fee" required
                        value="{{ old('shipping_outside_fee', $settings['shipping_outside_fee'] ?? 120) }}"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>
            </div>
        </div>

        <div class="space-y-4 rounded-xl bg-white p-6 shadow-sm ring-1 ring-brand-navy/5">
            <h2 class="font-serif text-lg font-bold">Free Delivery Offer</h2>

            <div class="max-w-xs">
                <label class="block text-sm font-medium text-gray-700">Free delivery over (৳)</label>
                <input type="number" step="1" min="0" name="free_shipping_threshold"
                    value="{{ old('free_shipping_threshold', $settings['free_shipping_threshold'] ?? '') }}" placeholder="e.g. 2000"
                    class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
            </div>
            <p class="text-xs text-gray-500">
                Orders at or above this amount get free delivery, and the cart shows a green progress bar
                telling customers how much more to add. Leave empty or 0 to turn the offer off.
            </p>
        </div>

        @php $sameDayOn = (bool) old('same_day_enabled', $settings['same_day_enabled'] ?? false); @endphp
        <div class="space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-brand-navy/5" x-data="{ on: {{ $sameDayOn ? 'true' : 'false' }} }">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="font-serif text-lg font-bold">Same Day Delivery</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Shown at checkout as an extra delivery option with its own charge.</p>
                </div>
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <input type="hidden" name="same_day_enabled" value="0">
                    <input type="checkbox" name="same_day_enabled" value="1" x-model="on" class="peer sr-only" @checked($sameDayOn)>
                    <span class="relative h-6 w-11 rounded-full bg-gray-200 transition peer-checked:bg-brand-orange after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
                    <span class="text-sm font-medium" x-text="on ? 'On' : 'Off'"></span>
                </label>
            </div>

            <div class="grid gap-5 sm:grid-cols-[1fr_180px]" x-show="on" x-cloak>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Option name</label>
                    <input type="text" name="same_day_label" value="{{ old('same_day_label', $settings['same_day_label'] ?? 'Same Day Delivery') }}"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Charge (৳) <span class="text-red-500">*</span></label>
                    <input type="number" step="1" min="0" name="same_day_fee" value="{{ old('same_day_fee', $settings['same_day_fee'] ?? '') }}" placeholder="e.g. 150"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Note shown to customers <span class="text-gray-400">(optional)</span></label>
                    <input type="text" name="same_day_note" maxlength="120" value="{{ old('same_day_note', $settings['same_day_note'] ?? '') }}" placeholder="e.g. Inside Dhaka only · order before 2 PM"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>
                <p class="text-xs text-gray-500 sm:col-span-2">
                    This charge always applies when the customer picks Same Day Delivery — the free-delivery offer covers standard delivery only.
                </p>
            </div>
        </div>

        <button type="submit" class="rounded-lg bg-brand-orange px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-navy">Save Delivery Charges</button>
    </form>
</x-admin-layout>
