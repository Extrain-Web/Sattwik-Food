<x-admin-layout title="Site Settings - Sattwik Foods Admin">
    <div class="mb-4">
        <a href="{{ route('admin.settings.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-brand-orange transition cursor-pointer">
            <i class="fa-solid fa-arrow-left"></i> Back to Settings
        </a>
    </div>
    <h1 class="font-serif text-2xl font-bold">Site & Branding Settings</h1>

    @if ($errors->any())
        <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.settings.update') }}" method="POST" class="mt-6 max-w-2xl space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-brand-navy/5">
        @csrf
        @method('PUT')

        <div>
            <label class="text-sm font-medium">Footer About Text</label>
            <textarea name="site_description" rows="3" class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">{{ old('site_description', $settings['site_description'] ?? '') }}</textarea>
            <p class="mt-1 text-xs text-brand-navy/50">Shown in the footer, and also used as the default meta description (Google / social preview text) of every page that has no description of its own.</p>
        </div>

        <div>
            <label class="text-sm font-medium"><i class="fa-solid fa-bolt w-4 text-brand-orange"></i> Flash Sale Ends At</label>
            @php
                $flashEnds = old('flash_sale_ends_at', rescue(fn () => filled($settings['flash_sale_ends_at'] ?? null)
                    ? \Carbon\Carbon::parse($settings['flash_sale_ends_at'])->format('Y-m-d\TH:i') : '', '', false));
            @endphp
            <input type="datetime-local" name="flash_sale_ends_at" value="{{ $flashEnds }}"
                class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none sm:w-auto">
            <p class="mt-1 text-xs text-brand-navy/50">Countdown target of the home-page Flash Sale. Leave empty (or let it pass) to count down to the end of the current week.</p>
        </div>

        <p class="text-xs text-brand-navy/50">The Facebook, Instagram and X links below are used for SEO (Google's business profile data). The footer's social icons are managed in <a href="{{ route('admin.social-links.edit') }}" class="font-semibold text-brand-orange hover:underline">Social Links</a>; App Store and Google Play links are shown in the footer.</p>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="text-sm font-medium"><i class="fa-brands fa-facebook-f w-4 text-brand-orange"></i> Facebook URL <span class="font-normal text-brand-navy/40">(SEO)</span></label>
                <input type="text" name="facebook_url" value="{{ old('facebook_url', $settings['facebook_url'] ?? '') }}"
                    class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
            </div>
            <div>
                <label class="text-sm font-medium"><i class="fa-brands fa-instagram w-4 text-brand-orange"></i> Instagram URL <span class="font-normal text-brand-navy/40">(SEO)</span></label>
                <input type="text" name="instagram_url" value="{{ old('instagram_url', $settings['instagram_url'] ?? '') }}"
                    class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
            </div>
            <div>
                <label class="text-sm font-medium"><i class="fa-brands fa-x-twitter w-4 text-brand-orange"></i> X / Twitter URL <span class="font-normal text-brand-navy/40">(SEO)</span></label>
                <input type="text" name="twitter_url" value="{{ old('twitter_url', $settings['twitter_url'] ?? '') }}"
                    class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
            </div>
            <div>
                <label class="text-sm font-medium"><i class="fa-brands fa-apple w-4 text-brand-orange"></i> App Store URL <span class="font-normal text-brand-navy/40">(footer)</span></label>
                <input type="text" name="app_store_url" value="{{ old('app_store_url', $settings['app_store_url'] ?? '') }}"
                    class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
            </div>
            <div>
                <label class="text-sm font-medium"><i class="fa-brands fa-google-play w-4 text-brand-orange"></i> Google Play URL <span class="font-normal text-brand-navy/40">(footer)</span></label>
                <input type="text" name="google_play_url" value="{{ old('google_play_url', $settings['google_play_url'] ?? '') }}"
                    class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-3">
            <div>
                <label class="text-sm font-medium">Address</label>
                <input type="text" name="contact_address" value="{{ old('contact_address', $settings['contact_address'] ?? '') }}"
                    class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
            </div>
            <div>
                <label class="text-sm font-medium">Phone</label>
                <input type="text" name="contact_phone" value="{{ old('contact_phone', $settings['contact_phone'] ?? '') }}"
                    class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
            </div>
            <div>
                <label class="text-sm font-medium">Email</label>
                <input type="email" name="contact_email" value="{{ old('contact_email', $settings['contact_email'] ?? '') }}"
                    class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
            </div>
        </div>

        <button type="submit" class="rounded-lg bg-brand-orange px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-navy">Save Settings</button>
    </form>
</x-admin-layout>
