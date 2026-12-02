<x-admin-layout title="SMTP Settings - Sattwik Foods Admin">
    <div class="mb-4">
        <a href="{{ route('admin.settings.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-brand-orange transition cursor-pointer">
            <i class="fa-solid fa-arrow-left"></i> Back to Settings
        </a>
    </div>
    <h1 class="font-serif text-2xl font-bold">SMTP Settings</h1>
    <p class="mt-1 text-sm text-brand-navy/60">Configure your email server to send notifications.</p>

    @if ($errors->any())
        <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px]">
        {{-- Mail server configuration --}}
        <form action="{{ route('admin.smtp.update') }}" method="POST" class="rounded-xl bg-white shadow-sm ring-1 ring-brand-navy/5">
            @csrf
            @method('PUT')

            <div class="border-b border-brand-navy/10 px-6 py-4">
                <h2 class="font-serif text-lg font-bold">Mail Server Configuration</h2>
            </div>

            <div class="grid gap-5 px-6 py-6 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700">SMTP Host</label>
                    <input type="text" name="smtp_host" value="{{ old('smtp_host', $settings['smtp_host'] ?? '') }}" placeholder="smtp.gmail.com"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">SMTP Port</label>
                    <input type="text" name="smtp_port" value="{{ old('smtp_port', $settings['smtp_port'] ?? '') }}" placeholder="587 or 465"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">SMTP Username</label>
                    <input type="text" name="smtp_username" value="{{ old('smtp_username', $settings['smtp_username'] ?? '') }}" placeholder="you@yourdomain.com"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">SMTP Password / App Password</label>
                    <input type="password" name="smtp_password" value="" placeholder="{{ ($settings['smtp_password'] ?? '') ? '•••••••••• (leave blank to keep)' : '' }}"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                    @if (filled($settings['smtp_password'] ?? null))
                        <label class="mt-2 inline-flex items-center gap-2 text-xs text-gray-600">
                            <input type="checkbox" name="clear_smtp_password" value="1" class="rounded border-gray-300 text-brand-orange focus:ring-brand-orange">
                            Remove saved password
                        </label>
                    @endif
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Encryption Protocol</label>
                    @php $enc = old('smtp_encryption', $settings['smtp_encryption'] ?? 'tls'); @endphp
                    <select name="smtp_encryption" class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                        <option value="tls" @selected($enc === 'tls')>TLS</option>
                        <option value="ssl" @selected($enc === 'ssl')>SSL</option>
                        <option value="none" @selected($enc === 'none')>None</option>
                    </select>
                </div>
            </div>

            <div class="grid gap-5 border-t border-brand-navy/10 px-6 py-6 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Sender Email (From)</label>
                    <input type="email" name="smtp_from_email" value="{{ old('smtp_from_email', $settings['smtp_from_email'] ?? '') }}" placeholder="noreply@yourdomain.com"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Sender Name (From Name)</label>
                    <input type="text" name="smtp_from_name" value="{{ old('smtp_from_name', $settings['smtp_from_name'] ?? '') }}" placeholder="Sattwik Foods"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>
            </div>

            {{-- Order emails --}}
            @php
                $mailCustomer = old('order_mail_customer', $settings['order_mail_customer'] ?? '1') === '1';
                $mailAdmin = old('order_mail_admin', $settings['order_mail_admin'] ?? '1') === '1';
            @endphp
            <div class="border-t border-brand-navy/10 px-6 py-6">
                <h3 class="flex items-center gap-2 font-serif text-base font-bold"><i class="fa-solid fa-envelope-open-text text-brand-orange"></i> Order Emails</h3>
                <p class="mt-1 text-xs text-brand-navy/60">Sent automatically every time a new order is placed on the website.</p>

                <div class="mt-4 space-y-3">
                    <label class="flex items-start gap-3 text-sm">
                        <input type="hidden" name="order_mail_customer" value="0">
                        <input type="checkbox" name="order_mail_customer" value="1" @checked($mailCustomer) class="mt-0.5 rounded border-gray-300 text-brand-orange focus:ring-brand-orange">
                        <span><span class="font-medium text-gray-800">Email the customer</span> <span class="block text-xs text-gray-500">Order confirmation (order number, items, total). Only when the customer typed an email at checkout.</span></span>
                    </label>
                    <label class="flex items-start gap-3 text-sm">
                        <input type="hidden" name="order_mail_admin" value="0">
                        <input type="checkbox" name="order_mail_admin" value="1" @checked($mailAdmin) class="mt-0.5 rounded border-gray-300 text-brand-orange focus:ring-brand-orange">
                        <span><span class="font-medium text-gray-800">Email the admin</span> <span class="block text-xs text-gray-500">Short "new order" alert: order number, customer, phone, new / returning customer, items, total.</span></span>
                    </label>
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700">Admin email(s) for new-order alerts</label>
                    <input type="text" name="order_admin_emails" value="{{ old('order_admin_emails', $settings['order_admin_emails'] ?? '') }}" placeholder="{{ $settings['contact_email'] ?? 'owner@gmail.com' }}"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                    <p class="mt-1 text-xs text-gray-500">Separate several addresses with a comma. Left empty, alerts go to the store contact email{{ filled($settings['contact_email'] ?? null) ? ' ('.$settings['contact_email'].')' : '' }}.</p>
                </div>
            </div>

            <div class="flex justify-end border-t border-brand-navy/10 px-6 py-4">
                <button type="submit" class="rounded-lg bg-brand-orange px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-navy">Save Settings</button>
            </div>
        </form>

        {{-- Test --}}
        <div class="h-fit rounded-xl bg-white shadow-sm ring-1 ring-brand-navy/5">
            <div class="flex items-center gap-3 border-b border-brand-navy/10 px-6 py-4">
                <i class="fa-solid fa-paper-plane text-brand-orange"></i>
                <h2 class="font-serif text-lg font-bold">Test Configuration</h2>
            </div>

            <form action="{{ route('admin.smtp.test') }}" method="POST" class="space-y-4 px-6 py-6">
                @csrf
                <p class="text-sm text-brand-navy/60">Send a test email to verify that your SMTP credentials work.</p>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Recipient Email Address</label>
                    <input type="email" name="test_email" required placeholder="you@example.com"
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>

                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-brand-navy px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-orange">
                    <i class="fa-solid fa-flask"></i> Send Test Email
                </button>
            </form>
        </div>
    </div>
</x-admin-layout>
