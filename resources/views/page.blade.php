<x-layout :title="$page->title.' - Sattwik Foods'" :description="$page->meta_description">
    {{-- Extra typography for policy/info pages, on top of .prose-page in app.css. --}}
    <style>
        .page-body { max-width: 52rem; margin-inline: auto; font-size: 0.95rem; overflow-wrap: anywhere; }
        .page-body > :first-child { margin-top: 0; }
        .page-body h2 { padding-top: 1.1rem; border-top: 1px solid rgb(15 33 68 / 0.08); }
        .page-body > h2:first-child, .page-body blockquote + h2 { border-top: 0; padding-top: 0; }
        .page-body h3 { font-size: 1.05rem; margin-block: 1.1em 0.4em; }
        .page-body > p:first-child em { display: inline-block; font-style: normal; font-size: 0.8rem; color: rgb(15 33 68 / 0.55); background: rgb(15 33 68 / 0.04); border-radius: 9999px; padding: 0.2rem 0.75rem; }
        /* Short Bangla summary box at the top of a page */
        .page-body blockquote {
            font-family: var(--font-bangla);
            font-style: normal;
            line-height: 1.8;
            color: #0f2144;
            background: #fff7ed;
            border: 1px solid #fed7aa;
            border-left: 4px solid #f97316;
            border-radius: 0.75rem;
            padding: 0.9rem 1.1rem;
            margin-block: 1.25rem 1.5rem;
        }
        .page-body blockquote + blockquote { margin-top: -1.5rem; border-top: 0; border-top-left-radius: 0; border-top-right-radius: 0; }
        .page-body ol > li::marker { color: #f97316; font-weight: 700; }
        .page-body ul > li::marker { color: #f97316; }
        /* Quill 2 saves every list as <ol> with data-list on each item */
        .page-body li[data-list="bullet"] { list-style-type: disc; }
        .page-body li[data-list="ordered"] { list-style-type: decimal; }
        .page-body .ql-ui { display: none; }
        .page-body .ql-align-center { text-align: center; }
        .page-body .ql-align-right { text-align: right; }
        .page-body .ql-align-justify { text-align: justify; }
        .page-body table { display: block; overflow-x: auto; }
        @media (max-width: 640px) {
            .page-body { font-size: 0.9rem; }
            .page-body h2 { font-size: 1.2rem; }
            .page-body ul, .page-body ol { padding-left: 1.2rem; }
        }
    </style>

    <section class="gb-container py-8 md:py-11">
        <nav class="text-sm text-brand-navy/50">
            <a href="{{ route('home') }}" wire:navigate class="hover:text-brand-orange">Home</a>
            <span class="mx-1">/</span>
            <span class="text-brand-navy">{{ $page->title }}</span>
        </nav>

        <h1 class="mt-4 text-xl sm:text-3xl font-bold text-gray-800 mb-2 sm:mb-4">{{ $page->title }}</h1>

        <div class="prose-page mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-brand-navy/5 sm:p-8 lg:p-10">
            <div class="page-body">
                {!! $page->content !!}
            </div>
        </div>
    </section>
</x-layout>
