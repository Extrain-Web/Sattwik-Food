<x-admin-layout :title="($faq->exists ? 'Edit FAQ' : 'New FAQ').' - Sattwik Foods Admin'">
    <h1 class="font-serif text-2xl font-bold">{{ $faq->exists ? 'প্রশ্ন এডিট' : 'নতুন প্রশ্ন' }}</h1>

    <form action="{{ $faq->exists ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}" method="POST"
        class="mt-6 max-w-2xl space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-brand-navy/5">
        @csrf
        @if ($faq->exists) @method('PUT') @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div>
            <label class="text-sm font-medium">প্রশ্ন</label>
            <input type="text" name="question" value="{{ old('question', $faq->question) }}" required maxlength="255" placeholder="যেমন: ডেলিভারি চার্জ কত?"
                class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
        </div>

        <div>
            <label class="text-sm font-medium">উত্তর</label>
            <textarea name="answer" rows="5" required maxlength="5000"
                class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">{{ old('answer', $faq->answer) }}</textarea>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="text-sm font-medium">ক্রম (ছোট সংখ্যা আগে দেখাবে)</label>
                <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $faq->sort_order) }}"
                    class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
            </div>
            <label class="flex items-center gap-2 self-end pb-2.5">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $faq->is_active)) class="h-4 w-4 rounded border-brand-navy/30 text-brand-orange">
                <span class="text-sm font-medium">চালু (সাইটে দেখাবে)</span>
            </label>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="rounded-lg bg-brand-orange px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-navy">Save</button>
            <a href="{{ route('admin.faqs.index') }}" class="rounded-lg border border-brand-navy/15 px-6 py-2.5 text-sm font-medium hover:bg-brand-bg">Cancel</a>
        </div>
    </form>
</x-admin-layout>
