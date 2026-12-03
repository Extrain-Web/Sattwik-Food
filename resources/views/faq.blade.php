<x-layout title="সাধারণ জিজ্ঞাসা (FAQ) | Sattwik Foods" description="Sattwik Foods-এর গাওয়া ঘি, অর্ডার, ডেলিভারি ও পেমেন্ট নিয়ে সাধারণ প্রশ্নের উত্তর।">
    <section class="sf-page-hero">
        <div class="sf-wrap">
            <nav class="sf-crumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">হোম</a><i class="fa-solid fa-angle-right text-[10px]"></i><span>FAQ</span>
            </nav>
            <h1 class="sf-page-title">সাধারণ জিজ্ঞাসা</h1>
            <p class="sf-page-sub">অর্ডার, ডেলিভারি, পেমেন্ট আর আমাদের ঘি নিয়ে যা জানতে চান।</p>
            <span class="sf-gold-line"></span>
        </div>
    </section>

    <section class="sf-sec">
        <div class="sf-wrap max-w-3xl">
            @if ($faqs->isEmpty())
                <p class="py-8 text-center text-lg text-[var(--sf-ink-soft)]">শীঘ্রই প্রশ্ন-উত্তর যোগ করা হবে।</p>
            @else
                @include('partials.sattwik-faq-list', ['faqs' => $faqs])
            @endif

            <div class="sf-cta mt-10">
                <div>
                    <p class="sf-cta-title">আরও কিছু জানার আছে?</p>
                    <p class="mt-1 text-[16px] text-[#fbe9cf]">কল বা WhatsApp করুন, আমরা সাহায্য করব।</p>
                </div>
                <div class="sf-cta-actions">
                    <a href="{{ route('contact') }}" class="sf-btn sf-btn-gold"><i class="fa-solid fa-headset"></i>যোগাযোগ করুন</a>
                </div>
            </div>
        </div>
    </section>
</x-layout>
