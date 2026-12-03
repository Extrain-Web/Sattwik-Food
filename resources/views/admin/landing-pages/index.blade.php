<x-admin-layout title="Landing Pages - Sattwik Foods Admin">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-serif text-2xl font-bold">Landing Pages</h1>
            <p class="mt-1 text-sm text-brand-navy/60">প্রোডাক্ট / ক্যাম্পেইন পেজ — একই পেজে অর্ডার ফর্ম। সব অর্ডার Orders-এ আসে।</p>
        </div>
        <a href="{{ route('admin.landing-pages.create') }}" class="rounded-lg bg-brand-orange px-4 py-2 text-sm font-semibold text-white hover:bg-brand-navy">
            <i class="fa-solid fa-plus"></i> নতুন ল্যান্ডিং পেজ
        </a>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>
    @endif

    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($pages as $page)
            @php $hero = \App\Models\LandingPage::imageUrl($page->hero_image); @endphp
            <div class="flex flex-col overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-brand-navy/5">
                <div class="relative aspect-[16/7] bg-gradient-to-br from-[#851624] to-[#5f0f19]">
                    @if ($hero)
                        <img src="{{ $hero }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-80">
                    @endif
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent px-4 pb-3 pt-8">
                        <p class="font-serif text-lg font-bold text-white">{{ $page->headline }}</p>
                    </div>
                    <div class="absolute left-3 top-3 flex gap-1.5">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $page->is_active ? 'bg-green-500 text-white' : 'bg-gray-700 text-white' }}">{{ $page->is_active ? 'চালু' : 'বন্ধ' }}</span>
                        @if ($page->show_in_menu)
                            <span class="rounded-full bg-amber-400 px-2.5 py-0.5 text-xs font-semibold text-amber-950">মেনুতে আছে</span>
                        @endif
                    </div>
                </div>
                <div class="flex flex-1 flex-col gap-2 p-4">
                    <p class="text-sm"><span class="text-brand-navy/50">মেনুর নাম:</span> <b>{{ $page->name }}</b></p>
                    <a href="{{ route('landing.show', $page) }}" target="_blank" class="truncate text-sm font-medium text-blue-700 hover:underline">{{ url($page->slug) }} <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i></a>
                    <p class="text-xs text-brand-navy/50">{{ count($page->product_ids ?? []) ?: 'সব' }}টা প্যাক · FAQ {{ $page->show_faq ? 'দেখাবে' : 'দেখাবে না' }}</p>
                    <div class="mt-auto flex flex-wrap gap-2 pt-2">
                        <a href="{{ route('admin.landing-pages.edit', $page) }}" class="rounded-lg bg-brand-orange px-3 py-1.5 text-xs font-semibold text-white"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                        <form action="{{ route('admin.landing-pages.toggle', $page) }}" method="POST">
                            @csrf @method('PATCH')
                            <button type="submit" class="rounded-lg border border-brand-navy/15 px-3 py-1.5 text-xs font-semibold hover:bg-brand-bg">
                                <i class="fa-solid {{ $page->is_active ? 'fa-eye-slash' : 'fa-eye' }}"></i> {{ $page->is_active ? 'বন্ধ করুন' : 'চালু করুন' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.landing-pages.duplicate', $page) }}" method="POST">
                            @csrf
                            <button type="submit" class="rounded-lg border border-brand-navy/15 px-3 py-1.5 text-xs font-semibold hover:bg-brand-bg"><i class="fa-solid fa-copy"></i> কপি</button>
                        </form>
                        <form action="{{ route('admin.landing-pages.destroy', $page) }}" method="POST" onsubmit="return confirm('এই ল্যান্ডিং পেজটা মুছে ফেলবেন? (অর্ডারগুলো থাকবে)')">
                            @csrf @method('DELETE')
                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-xl bg-white px-4 py-10 text-center text-brand-navy/50 shadow-sm ring-1 ring-brand-navy/5 md:col-span-2 xl:col-span-3">এখনো কোনো ল্যান্ডিং পেজ নেই।</div>
        @endforelse
    </div>
</x-admin-layout>
