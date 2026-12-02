{{--
    Homepage section heading: accent bar + title (+ optional subtitle) and a "View all" link.
    @include('partials.home-section-head', ['title' => '...', 'subtitle' => null, 'link' => url, 'linkText' => 'View All'])
--}}
<div class="mb-3 flex items-end justify-between gap-4 sm:mb-4">
    <div class="min-w-0">
        <h2 class="flex items-center gap-2.5 text-lg font-extrabold tracking-tight text-brand-navy sm:text-2xl">
            <span class="inline-block h-5 w-1.5 shrink-0 rounded-full bg-brand-orange sm:h-6"></span>
            <span class="truncate">{{ $title }}</span>
        </h2>
        @if (!empty($subtitle))
            <p class="mt-1 pl-4 text-xs text-brand-navy/55 sm:text-sm">{{ $subtitle }}</p>
        @endif
    </div>
    @if (!empty($link))
        <a href="{{ $link }}" wire:navigate
            class="group/va inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold text-brand-orange transition hover:text-brand-navy sm:text-sm">
            {{ $linkText ?? 'View All' }}
            <i class="fa-solid fa-arrow-right text-[10px] transition-transform group-hover/va:translate-x-0.5"></i>
        </a>
    @endif
</div>
