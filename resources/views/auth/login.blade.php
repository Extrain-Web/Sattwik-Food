<x-layout title="Login - Sattwik Foods">
    <section class="mx-auto max-w-md px-4 pt-2 sm:pt-4 md:pt-6 pb-8 sm:pb-12 sm:px-6 lg:px-8">
        <div class="rounded-2xl bg-white p-6 sm:p-8 shadow-sm ring-1 ring-brand-navy/5">
            <h1 class="text-center font-serif text-2xl font-bold">Welcome Back</h1>
            <p class="mt-1 text-center text-sm text-brand-navy/50">আপনার Sattwik Foods অ্যাকাউন্টে লগইন করুন</p>

            @if ($errors->any())
                <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label class="text-sm font-medium">Email</label>
                    <input type="email" name="email" value="{{ is_string(old('email')) ? old('email') : '' }}" required autofocus
                        class="mt-1 w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 text-sm focus:border-brand-orange focus:outline-none">
                </div>

                <div>
                    <label class="text-sm font-medium">Password</label>
                    <div class="relative mt-1">
                        <input type="password" id="login-password" name="password" required
                            class="w-full rounded-lg border border-brand-navy/15 px-4 py-2.5 pr-10 text-sm focus:border-brand-orange focus:outline-none">
                        <button type="button" onclick="togglePasswordVisibility('login-password', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-brand-navy/50 hover:text-brand-orange cursor-pointer transition-colors" aria-label="Toggle password visibility">
                            <i class="fa-solid fa-eye text-sm eye-open"></i>
                            <i class="fa-solid fa-eye-slash text-sm eye-closed" style="display: none;"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-brand-navy/30 text-brand-orange focus:ring-brand-orange">
                        <span>Remember me</span>
                    </label>
                    <a href="{{ route('password.request') }}" class="font-medium text-brand-orange hover:underline text-xs">
                        Forgot password?
                    </a>
                </div>

                <button type="submit" class="w-full rounded-lg bg-brand-orange py-2.5 text-sm font-semibold text-white transition hover:bg-brand-navy cursor-pointer">
                    Sign In
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-brand-navy/60">
                Don't have an account?
                <a href="{{ route('register') }}" class="font-medium text-brand-orange hover:underline">Create one</a>
            </p>
        </div>
    </section>

    <script>
        function togglePasswordVisibility(inputId, button) {
            const input = document.getElementById(inputId) || button.closest('.relative')?.querySelector('input');
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            const openIcon = button.querySelector('.eye-open');
            const closedIcon = button.querySelector('.eye-closed');

            if (openIcon && closedIcon) {
                if (isPassword) {
                    openIcon.style.display = 'none';
                    closedIcon.style.display = '';
                    button.classList.add('text-brand-orange');
                    button.classList.remove('text-brand-navy/50');
                } else {
                    openIcon.style.display = '';
                    closedIcon.style.display = 'none';
                    button.classList.remove('text-brand-orange');
                    button.classList.add('text-brand-navy/50');
                }
            }
        }
    </script>
</x-layout>
