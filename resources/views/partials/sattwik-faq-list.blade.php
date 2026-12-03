{{-- FAQ accordion. @include('partials.sattwik-faq-list', ['faqs' => $faqs]) --}}
<div class="sf-faq" x-data="{ open: 0 }">
    @foreach ($faqs as $faq)
        <div class="sf-faq-item" :class="open === {{ $loop->index }} && 'is-open'">
            <button type="button" class="sf-faq-q" @click="open = open === {{ $loop->index }} ? null : {{ $loop->index }}"
                :aria-expanded="(open === {{ $loop->index }}).toString()">
                <span>{{ $faq->question }}</span>
                <i class="fa-solid fa-chevron-down sf-faq-chev"></i>
            </button>
            <div class="sf-faq-a" x-show="open === {{ $loop->index }}" x-collapse x-cloak>
                {!! nl2br(e($faq->answer)) !!}
            </div>
        </div>
    @endforeach
</div>
