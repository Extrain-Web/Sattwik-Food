<x-admin-layout title="FAQ - Sattwik Foods Admin">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-serif text-2xl font-bold">FAQ</h1>
            <p class="mt-1 text-sm text-brand-navy/60">সাইটের <a href="{{ route('faq') }}" target="_blank" class="text-brand-orange underline">/faq</a> পেজে আর ল্যান্ডিং পেজে দেখায়।</p>
        </div>
        <a href="{{ route('admin.faqs.create') }}" class="rounded-lg bg-brand-orange px-4 py-2 text-sm font-semibold text-white hover:bg-brand-navy">
            <i class="fa-solid fa-plus"></i> নতুন প্রশ্ন
        </a>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>
    @endif

    <div class="mt-6 space-y-3">
        @forelse ($faqs as $faq)
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-brand-navy/5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-brand-navy"><span class="mr-1 text-brand-navy/40">#{{ $faq->sort_order }}</span> {{ $faq->question }}</p>
                        <p class="mt-1 line-clamp-2 text-sm text-brand-navy/60">{{ $faq->answer }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $faq->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-500' }}">{{ $faq->is_active ? 'চালু' : 'বন্ধ' }}</span>
                        <a href="{{ route('admin.faqs.edit', $faq) }}" class="rounded-lg border border-brand-navy/15 px-3 py-1.5 text-xs font-semibold hover:bg-brand-bg"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                        <form action="{{ route('admin.faqs.destroy', $faq) }}" method="POST" onsubmit="return confirm('এই প্রশ্নটা মুছে ফেলবেন?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-xl bg-white px-4 py-10 text-center text-brand-navy/50 shadow-sm ring-1 ring-brand-navy/5">এখনো কোনো প্রশ্ন নেই।</div>
        @endforelse
    </div>
</x-admin-layout>
