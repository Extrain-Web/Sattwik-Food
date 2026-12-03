<x-admin-layout title="Combo Offers - Sattwik Foods Admin">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-serif text-2xl font-bold">Combo Offers</h1>
            <p class="mt-1 text-sm text-brand-navy/60">কয়েকটা পণ্য একসাথে কম দামে। সাইটে <a href="{{ route('shop', ['combo' => 1]) }}" target="_blank" class="text-brand-orange underline">প্রোডাক্ট → কম্বো অফার</a>-এ দেখায়।</p>
        </div>
        <a href="{{ route('admin.combos.create') }}" class="rounded-lg bg-brand-orange px-4 py-2 text-sm font-semibold text-white hover:bg-brand-navy">
            <i class="fa-solid fa-plus"></i> নতুন কম্বো
        </a>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>
    @endif

    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($combos as $combo)
            @php
                $regular = (float) $combo->old_price;
                $save = max(0, $regular - (float) $combo->price);
            @endphp
            <div class="flex flex-col rounded-xl bg-white p-4 shadow-sm ring-1 ring-brand-navy/5">
                <div class="flex gap-3">
                    <img src="{{ image_url($combo->main_image) }}" alt="" class="h-20 w-20 shrink-0 rounded-lg object-cover">
                    <div class="min-w-0">
                        <p class="font-semibold text-brand-navy">{{ $combo->name }}</p>
                        <span class="mt-1 inline-block rounded-full px-2.5 py-0.5 text-xs font-medium {{ $combo->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-500' }}">{{ $combo->is_active ? 'চালু' : 'বন্ধ' }}</span>
                    </div>
                </div>
                <ul class="mt-3 space-y-1 rounded-lg bg-brand-bg px-3 py-2 text-sm">
                    @foreach ($combo->comboItems as $item)
                        <li class="flex justify-between gap-2"><span class="truncate">{{ $item->product?->name ?? '(মুছে ফেলা পণ্য)' }}</span><span class="shrink-0 text-brand-navy/60">× {{ $item->quantity }}</span></li>
                    @endforeach
                </ul>
                <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="rounded-lg border border-brand-navy/10 p-2"><p class="text-brand-navy/50">রেগুলার</p><p class="font-semibold line-through">৳{{ number_format($regular) }}</p></div>
                    <div class="rounded-lg border border-brand-orange/40 bg-brand-orange/5 p-2"><p class="text-brand-navy/50">কম্বো দাম</p><p class="font-bold text-brand-orange">৳{{ number_format((float) $combo->price) }}</p></div>
                    <div class="rounded-lg border border-green-200 bg-green-50 p-2"><p class="text-brand-navy/50">ছাড়</p><p class="font-semibold text-green-700">৳{{ number_format($save) }}</p></div>
                </div>
                <p class="mt-2 text-xs text-brand-navy/50">বিক্রি করা যাবে: {{ $combo->available_stock }}টা (পণ্যগুলোর স্টক অনুযায়ী)</p>
                <div class="mt-auto flex flex-wrap gap-2 pt-3">
                    <a href="{{ route('admin.combos.edit', $combo) }}" class="rounded-lg bg-brand-orange px-3 py-1.5 text-xs font-semibold text-white"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                    <a href="{{ route('products.show', $combo) }}" target="_blank" class="rounded-lg border border-brand-navy/15 px-3 py-1.5 text-xs font-semibold hover:bg-brand-bg"><i class="fa-solid fa-eye"></i> দেখুন</a>
                    <form action="{{ route('admin.combos.destroy', $combo) }}" method="POST" onsubmit="return confirm('এই কম্বোটা মুছে ফেলবেন?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-xl bg-white px-4 py-10 text-center text-brand-navy/50 shadow-sm ring-1 ring-brand-navy/5 md:col-span-2 xl:col-span-3">এখনো কোনো কম্বো অফার নেই।</div>
        @endforelse
    </div>
</x-admin-layout>
