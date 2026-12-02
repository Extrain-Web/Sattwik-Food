{{-- Account strip shown on every wholesale page + flash messages. --}}
@php
    $wsUser = auth()->user();
    $wsVerified = $wsUser && ($wsUser->isWholesaler() || $wsUser->isStaff());
    $wsCartCount = $wsUser && $wsUser->isWholesaler() ? app(\App\Services\WholesaleCart::class)->count() : 0;
@endphp

<div class="mt-4 flex flex-col gap-3 rounded-[16px] bg-white px-4 py-3 shadow-[0_10px_30px_-24px_rgba(15,23,42,0.5)] ring-1 ring-gray-100 sm:flex-row sm:items-center sm:justify-between sm:px-5">
    @if ($wsVerified)
        <p class="flex items-center gap-2.5 text-sm text-gray-600">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"><i class="fa-solid fa-circle-check"></i></span>
            <span>Signed in as <b class="text-gray-900">{{ $wsUser->name }}</b> · <span class="font-semibold text-emerald-600">{{ $wsUser->isWholesaler() ? 'Verified wholesaler' : 'Admin preview' }}</span></span>
        </p>
        <div class="flex flex-wrap items-center gap-2">
            @if ($wsUser->isWholesaler())
                <a href="{{ route('wholesale.orders') }}" wire:navigate class="inline-flex h-9 items-center gap-2 rounded-[10px] px-3 text-sm font-semibold text-gray-700 ring-1 ring-gray-200 transition hover:text-[var(--color-primary)] hover:ring-[var(--color-primary)]">
                    <i class="fa-solid fa-receipt text-xs"></i> My orders
                </a>
                <a href="{{ route('wholesale.cart') }}" wire:navigate class="relative inline-flex h-9 items-center gap-2 rounded-[10px] bg-[var(--color-primary)] px-3.5 text-sm font-semibold text-white transition hover:opacity-90">
                    <i class="fa-solid fa-cart-shopping text-xs"></i> Wholesale cart
                    @if ($wsCartCount)
                        <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-white px-1.5 text-[11px] font-bold text-[var(--color-primary)]">{{ $wsCartCount }}</span>
                    @endif
                </a>
            @endif
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-[10px] px-3 text-sm font-medium text-gray-500 transition hover:bg-red-50 hover:text-red-600">
                    <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i> Sign out
                </button>
            </form>
        </div>
    @elseif ($wsUser)
        {{-- Signed in, but not with a wholesale account: the wholesale sign-in page is for guests only. --}}
        <p class="flex items-center gap-2.5 text-sm text-gray-600">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-600"><i class="fa-solid fa-user-lock text-xs"></i></span>
            @if ($wsUser->role === 'wholesaler_suspended')
                <span>Signed in as <b class="text-gray-900">{{ $wsUser->name }}</b>. Your wholesale access is <b class="text-gray-900">paused</b> — please contact us, or apply again with this email and your current password.</span>
            @else
                <span>You're signed in as <b class="text-gray-900">{{ $wsUser->name }}</b> with a <b class="text-gray-900">retail customer</b> account. Wholesale prices need an approved wholesale account — sign out to log in as a wholesaler, or apply with a different email.</span>
            @endif
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-[10px] bg-[var(--color-primary)] px-4 text-sm font-semibold text-white transition hover:opacity-90">
                    <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i> Sign out
                </button>
            </form>
            <a href="{{ route('wholesale.apply') }}" wire:navigate class="inline-flex h-9 items-center gap-2 rounded-[10px] px-4 text-sm font-semibold text-gray-700 ring-1 ring-gray-200 transition hover:text-[var(--color-primary)] hover:ring-[var(--color-primary)]">
                Apply for an account
            </a>
        </div>
    @else
        <p class="flex items-center gap-2.5 text-sm text-gray-600">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[var(--color-primary-lightest)] text-[var(--color-primary)]"><i class="fa-solid fa-lock text-xs"></i></span>
            <span>Wholesale prices are visible to <b class="text-gray-900">verified wholesale customers</b> only.</span>
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('wholesale.login', ['redirect' => '/'.ltrim(request()->path(), '/')]) }}" wire:navigate class="inline-flex h-9 items-center gap-2 rounded-[10px] bg-[var(--color-primary)] px-4 text-sm font-semibold text-white transition hover:opacity-90">
                <i class="fa-solid fa-right-to-bracket text-xs"></i> Wholesale sign in
            </a>
            <a href="{{ route('wholesale.apply') }}" wire:navigate class="inline-flex h-9 items-center gap-2 rounded-[10px] px-4 text-sm font-semibold text-gray-700 ring-1 ring-gray-200 transition hover:text-[var(--color-primary)] hover:ring-[var(--color-primary)]">
                Apply for an account
            </a>
        </div>
    @endif
</div>

{{-- Validation errors (e.g. the number of cases); pages with their own error list pass wsHideErrors. --}}
@if (empty($wsHideErrors) && $errors->any())
    <div class="mt-3 flex items-center gap-2 rounded-[12px] border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-600">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span class="flex-1">{{ $errors->first() }}</span>
    </div>
@endif

@foreach (['wholesale_notice' => 'border-emerald-200 bg-emerald-50 text-emerald-700', 'wholesale_error' => 'border-red-200 bg-red-50 text-red-600'] as $wsKey => $wsTone)
    @if (session($wsKey))
        <div class="mt-3 flex items-center gap-2 rounded-[12px] border px-4 py-3 text-sm font-medium {{ $wsTone }}">
            <i class="fa-solid {{ $wsKey === 'wholesale_error' ? 'fa-circle-exclamation' : 'fa-circle-check' }}"></i>
            <span class="flex-1">{{ session($wsKey) }}</span>
            @if ($wsKey === 'wholesale_notice' && session('wholesale_added'))
                <a href="{{ route('wholesale.cart') }}" wire:navigate class="font-semibold underline">View cart</a>
            @endif
        </div>
    @endif
@endforeach
