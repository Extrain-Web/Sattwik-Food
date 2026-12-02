<x-layout title="Wholesale Sign In - Sattwik Foods">
    @php
        $inputClass = 'w-full rounded-[10px] border border-gray-200 bg-white px-4 py-3 text-sm text-gray-800 placeholder-gray-400 transition focus:border-[var(--color-primary)] focus:outline-none focus:ring-4 focus:ring-[rgba(var(--color-primary-rgb),0.10)]';
    @endphp

    <div class="relative isolate"
        style="background:radial-gradient(60% 50% at 90% -5%, rgba(250, 204, 21, 0.06), transparent 70%),linear-gradient(180deg, #FFFFFF 0%, #FFFEF9 55%, #FFFCF2 100%)">
        <section class="shell-c py-10 sm:py-14">
            <div class="mx-auto grid max-w-4xl overflow-hidden rounded-[22px] bg-white shadow-[0_24px_50px_-34px_rgba(15,23,42,0.55)] ring-1 ring-gray-100 md:grid-cols-[1fr_1.1fr]">
                <div class="cta-band !rounded-none px-7 py-9 sm:px-9">
                    <div class="relative">
                        <span class="cta-eyebrow"><i></i>Sattwik Foods Wholesale</span>
                        <h1 class="cta-h mt-3">Wholesale customer sign in</h1>
                        <p class="cta-p">Sign in with the email and password you chose when applying. Your account must be approved by our team.</p>
                        <ul class="mt-6 space-y-3 text-sm text-white/80">
                            @foreach (['See wholesale prices on every product', 'Order by the case from one cart', 'Track your wholesale orders'] as $point)
                                <li class="flex items-center gap-3"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/10 text-[11px] text-[var(--color-primary)]"><i class="fa-solid fa-check"></i></span>{{ $point }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <form action="{{ route('wholesale.login.attempt') }}" method="POST" class="px-6 py-8 sm:px-9 sm:py-10">
                    @csrf
                    <h2 class="text-xl font-extrabold text-gray-900">Sign in</h2>
                    <p class="mt-1 text-sm text-gray-500">Verified wholesale accounts only.</p>

                    @if (! empty($signedInUser))
                        <div class="mt-5 rounded-[12px] border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            You're signed in as <b>{{ $signedInUser->name }}</b>, which is not an approved wholesale account. Signing in below switches to your wholesale account.
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mt-5 rounded-[12px] border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">{{ $errors->first() }}</div>
                    @endif

                    <label for="wl-email" class="mb-1.5 mt-6 block text-[13px] font-semibold text-gray-700">Email</label>
                    <input id="wl-email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="you@company.com" class="{{ $inputClass }}">

                    <label for="wl-password" class="mb-1.5 mt-4 block text-[13px] font-semibold text-gray-700">Password</label>
                    <input id="wl-password" type="password" name="password" required autocomplete="current-password" placeholder="Your password" class="{{ $inputClass }}">

                    <div class="mt-4 flex items-center justify-between gap-3 text-sm">
                        <label class="flex items-center gap-2 text-gray-600">
                            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-gray-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)]"> Remember me
                        </label>
                        <a href="{{ route('password.request') }}" wire:navigate class="font-semibold text-[var(--color-primary)] hover:underline">Forgot password?</a>
                    </div>

                    <button type="submit" class="cta-primary mt-6 w-full cursor-pointer justify-center">
                        <i class="fa-solid fa-right-to-bracket"></i> Sign in
                    </button>

                    <p class="mt-6 text-center text-sm text-gray-500">
                        Not a wholesaler yet?
                        <a href="{{ route('wholesale.apply') }}" wire:navigate class="font-semibold text-[var(--color-primary)] hover:underline">Apply for a wholesale account</a>
                    </p>
                    <p class="mt-2 text-center text-xs text-gray-400">
                        <a href="{{ route('wholesale') }}" wire:navigate class="hover:text-gray-600"><i class="fa-solid fa-arrow-left mr-1"></i> Back to wholesale catalog</a>
                    </p>
                </form>
            </div>
        </section>
    </div>
</x-layout>
