{{--
    Sattwik Foods brand mark (badge logo) — used by the admin panel and the invoice.
    @include('partials.brand-logo', ['theme' => 'light'|'dark', 'size' => 'sm'|'md'|'lg'])
--}}
@php
    $size = $size ?? 'md';
    $height = ['sm' => 'h-9', 'md' => 'h-11 md:h-14', 'lg' => 'h-16'][$size] ?? 'h-11';
@endphp
<span class="inline-flex items-center">
    <img src="{{ asset('images/sattwik/sattwik-logo.png') }}" alt="Sattwik Foods" class="{{ $height }} w-auto">
</span>
