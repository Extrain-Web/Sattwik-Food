<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Sattwik Foods starter catalogue: the গাওয়া ঘি category, the 250 g / 500 g
 * packs, the hero banner and the shop's contact details.
 *
 * The FAYRO demo data this site was copied from (clothing products, categories,
 * banners) is only switched off (is_active = 0), never deleted, so it can be
 * turned back on from the admin panel. Safe to run more than once.
 *
 *   php artisan db:seed --class=SattwikFoodSeeder
 */
class SattwikFoodSeeder extends Seeder
{
    public function run(): void
    {
        // Product + banner pictures ship with the code (database/seeders/assets/sattwik)
        // and are copied to the public disk if a fresh install doesn't have them yet.
        foreach (glob(__DIR__.'/assets/sattwik/*') ?: [] as $file) {
            $target = 'sattwik/'.basename($file);
            if (! Storage::disk('public')->exists($target)) {
                Storage::disk('public')->put($target, file_get_contents($file));
            }
        }

        DB::transaction(function () {
            // ---- Switch off the copied FAYRO demo catalogue ----
            Product::where('slug', 'not like', 'sattwik-%')->update(['is_active' => false]);
            Category::where('slug', '!=', 'gawa-ghee')->update(['is_active' => false, 'show_on_home' => false]);
            Banner::where('image', 'not like', 'sattwik/%')->update(['is_active' => false]);

            // ---- Category ----
            $ghee = Category::updateOrCreate(['slug' => 'gawa-ghee'], [
                'parent_id' => null,
                'name' => 'গাওয়া ঘি',
                'sort_order' => 1,
                'is_active' => true,
                'show_on_home' => false, // the home page renders its own pack list
                'meta_title' => 'খাঁটি গাওয়া ঘি | Sattwik Foods',
                'meta_description' => 'বিশ্বস্ত খামারের দুধ থেকে তৈরি খাঁটি গাওয়া ঘি। সারা বাংলাদেশে হোম ডেলিভারি, ক্যাশ অন ডেলিভারি।',
            ]);

            // ---- Products ----
            $description = <<<'HTML'
<p><strong>Sattwik Foods-এর গাওয়া ঘি</strong> বিশ্বস্ত খামারের গরুর দুধের মাখন থেকে প্রচলিত পদ্ধতিতে ধীরে জ্বাল দিয়ে তৈরি। এতে কোনো কৃত্রিম রং, ফ্লেভার বা সংরক্ষক নেই।</p>
<h3>কেন আমাদের গাওয়া ঘি?</h3>
<ul>
    <li>বিশ্বস্ত খামারের দুধ থেকে প্রস্তুত</li>
    <li>প্রাকৃতিক ঘ্রাণ ও সমৃদ্ধ স্বাদ</li>
    <li>কোনো কৃত্রিম রং বা সংরক্ষক নেই</li>
    <li>নিরাপদ ও স্বাস্থ্যসম্মত প্যাকেজিং</li>
</ul>
<h3>ব্যবহার</h3>
<p>পোলাও, বিরিয়ানি, খিচুড়ি, মিষ্টান্ন, হালুয়া, পরোটা বা গরম ভাতের সাথে — প্রতিটি রান্নায় এনে দেয় অসাধারণ স্বাদ ও ঘ্রাণ।</p>
<h3>সংরক্ষণ</h3>
<p>শুকনো ও ঠান্ডা জায়গায় রাখুন। ব্যবহারের সময় শুকনো চামচ ব্যবহার করুন।</p>
HTML;

            $packs = [
                ['slug' => 'sattwik-gawa-ghee-250g', 'grams' => '২৫০', 'weight' => 0.25, 'price' => 450, 'image' => 'sattwik/ghee-250g.webp', 'sku' => 'SF-GHEE-250'],
                ['slug' => 'sattwik-gawa-ghee-500g', 'grams' => '৫০০', 'weight' => 0.5, 'price' => 850, 'image' => 'sattwik/ghee-500g.webp', 'sku' => 'SF-GHEE-500'],
            ];

            foreach ($packs as $pack) {
                $product = Product::updateOrCreate(['slug' => $pack['slug']], [
                    'category_id' => $ghee->id,
                    'brand_id' => null,
                    'name' => "গাওয়া ঘি — {$pack['grams']} গ্রাম",
                    'short_description' => 'বিশ্বস্ত খামারের দুধ থেকে তৈরি খাঁটি গাওয়া ঘি — স্বাদে ও ঘ্রাণে অতুলনীয়।',
                    'description' => $description,
                    'price' => $pack['price'],
                    'old_price' => null,
                    'stock' => 100,
                    'sku' => $pack['sku'],
                    'weight' => $pack['weight'],
                    'main_image' => $pack['image'],
                    'is_active' => true,
                    'is_featured' => true,
                    'is_best_seller' => false,
                    'is_new_arrival' => true,
                    'meta_title' => "গাওয়া ঘি {$pack['grams']} গ্রাম | Sattwik Foods",
                    'meta_description' => "Sattwik Foods-এর খাঁটি গাওয়া ঘি, {$pack['grams']} গ্রাম। সারা বাংলাদেশে হোম ডেলিভারি, ক্যাশ অন ডেলিভারি।",
                ]);

                $product->images()->delete();
                $product->images()->create(['image' => $pack['image'], 'sort_order' => 0]);
            }

            // ---- Hero banner (Admin → Banners → Hero can replace it) ----
            Banner::updateOrCreate(['image' => 'sattwik/hero-banner.webp'], [
                'type' => 'hero',
                'title' => 'Sattwik Foods গাওয়া ঘি — স্বাদে ও ঘ্রাণে অতুলনীয়',
                'subtitle' => null,
                'badge_text' => null,
                'link' => '/#products',
                'button_text' => null,
                'sort_order' => 1,
                'is_active' => true,
            ]);

            // ---- গাওয়া ঘি landing page at /gawa-ghee (Admin → Landing Pages) ----
            // firstOrCreate: a re-run never overwrites what the admin has edited.
            \App\Models\LandingPage::firstOrCreate(['slug' => 'gawa-ghee'], [
                'name' => 'গাওয়া ঘি',
                'is_active' => true,
                'show_in_menu' => true,
                'sort_order' => 1,
                'kicker' => 'Sattwik Foods-এর',
                'headline' => 'গাওয়া ঘি',
                'ribbon' => 'স্বাদে ও ঘ্রাণে অতুলনীয়',
                'points' => "বিশ্বস্ত খামারের দুধ থেকে প্রস্তুত\nপ্রাকৃতিক ঘ্রাণ ও সমৃদ্ধ স্বাদ\nকোনো কৃত্রিম রং বা সংরক্ষক নয়\nনিরাপদ ও স্বাস্থ্যসম্মত প্যাকেজিং",
                'hero_image' => 'images/sattwik/landing-hero.webp',
                'product_ids' => Product::whereIn('slug', ['sattwik-gawa-ghee-250g', 'sattwik-gawa-ghee-500g'])->orderBy('price')->pluck('id')->all(),
                'why_title' => 'কেন Sattwik Foods-এর গাওয়া ঘি?',
                'why_points' => "বিশ্বস্ত খামারের দুধ থেকে\n১০০% প্রাকৃতিক\nনিরাপদ ও স্বাস্থ্যসম্মত\nরান্নায় আনে অসাধারণ স্বাদ",
                'gallery_title' => 'প্রতিটি রান্নায় স্বাদের ছোঁয়া',
                'gallery' => [
                    ['image' => 'images/sattwik/food-biryani.webp', 'caption' => 'পোলাও ও বিরিয়ানি'],
                    ['image' => 'images/sattwik/food-halwa.webp', 'caption' => 'মিষ্টান্ন ও হালুয়া'],
                ],
                'show_faq' => true,
                'meta_title' => 'গাওয়া ঘি — স্বাদে ও ঘ্রাণে অতুলনীয় | Sattwik Foods',
                'meta_description' => 'Sattwik Foods-এর খাঁটি গাওয়া ঘি — বিশ্বস্ত খামারের দুধ থেকে তৈরি, কোনো কৃত্রিম রং বা সংরক্ষক নেই। ২৫০ ও ৫০০ গ্রাম প্যাক, সারা বাংলাদেশে ক্যাশ অন ডেলিভারি।',
            ]);

            // ---- Shop details ----
            $settings = [
                'site_description' => 'Sattwik Foods — বিশ্বস্ত খামারের দুধ থেকে তৈরি খাঁটি গাওয়া ঘি। স্বাদে ও ঘ্রাণে অতুলনীয়। সারা বাংলাদেশে হোম ডেলিভারি, ক্যাশ অন ডেলিভারি।',
                'contact_phone' => '01337639039',
                'quick_phone_number' => '01337639039',
                'quick_whatsapp_number' => '01337639039',
                // FAYRO's details — cleared until Sattwik Foods sends its own.
                'contact_email' => '',
                'contact_address' => '',
                // FAYRO's Meta Pixel and GTM container must not receive this site's traffic.
                'fb_pixel_id' => '',
                'fb_capi_token' => '',
                'gtm_container_id' => '',
            ] + $this->aboutAndContactSettings();
            foreach ($settings as $key => $value) {
                SiteSetting::set($key, $value);
            }
        });

        foreach (['home:banners', 'home:categories', 'home:brands', 'home:testimonials', 'nav:policy_pages', 'nav:categories', 'nav:search_categories', 'nav:search_filter_categories'] as $key) {
            Cache::forget($key);
        }
    }

    /**
     * Starter text for the About and Contact pages (Admin → About Page / Contact Page
     * can edit every field). Replaces the copied FAYRO clothing-shop text.
     */
    private function aboutAndContactSettings(): array
    {
        $json = fn (array $value) => json_encode($value, JSON_UNESCAPED_UNICODE);

        return [
            'about_hero_title' => 'খাঁটি গাওয়া ঘি, ঘরের চেনা স্বাদে',
            'about_hero_subtitle' => 'Sattwik Foods বিশ্বস্ত খামারের গরুর দুধ থেকে প্রচলিত পদ্ধতিতে তৈরি খাঁটি গাওয়া ঘি সারা বাংলাদেশে আপনার দরজায় পৌঁছে দেয়।',
            'about_title' => 'আমাদের গল্প',
            'about_content' => "ছোটবেলায় মা-নানির হাতে বানানো গাওয়া ঘি-এর সেই ঘ্রাণ আমরা অনেকেই ভুলতে পারি না। কিন্তু বাজারে খাঁটি ঘি খুঁজে পাওয়া আজ সহজ নয়। এই ভাবনা থেকেই Sattwik Foods-এর যাত্রা — ঘরের সেই চেনা স্বাদ আবার সবার টেবিলে ফিরিয়ে আনা।\n\nআমরা বিশ্বস্ত খামারের দুধের মাখন সংগ্রহ করি এবং প্রচলিত পদ্ধতিতে ধীরে ধীরে জ্বাল দিয়ে ঘি তৈরি করি। এতে কোনো কৃত্রিম রং, ফ্লেভার বা সংরক্ষক মেশানো হয় না। তারপর নিরাপদ ও স্বাস্থ্যসম্মত জারে প্যাক করে সারা বাংলাদেশে হোম ডেলিভারি দিই।",
            'about_image' => 'sattwik/ghee-500g.webp',
            'about_mission_title' => 'আমাদের মিশন',
            'about_mission_content' => 'প্রতিটি পরিবারের রান্নাঘরে ভেজালমুক্ত, খাঁটি ও স্বাস্থ্যকর গাওয়া ঘি ন্যায্য দামে পৌঁছে দেওয়া — যাতে প্রতিটি রান্নায় থাকে আসল স্বাদ আর ঘ্রাণ।',
            'about_mission_image' => '',
            'about_vision_title' => 'আমাদের ভিশন',
            'about_vision_content' => 'বাংলাদেশে খাঁটি ও প্রাকৃতিক খাদ্যপণ্যের সবচেয়ে বিশ্বস্ত নাম হয়ে ওঠা, যেখানে মান আর সততা নিয়ে কোনো আপস নেই।',
            'about_vision_image' => '',
            'about_counters_title' => 'এক নজরে Sattwik Foods',
            'about_counters' => $json([
                ['label' => 'জেলায় হোম ডেলিভারি', 'value' => '৬৪', 'suffix' => ''],
                ['label' => 'প্রাকৃতিক উপাদান', 'value' => '১০০', 'suffix' => '%'],
                ['label' => 'কৃত্রিম রং বা সংরক্ষক', 'value' => '০', 'suffix' => ''],
                ['label' => 'সাইজের প্যাক', 'value' => '২', 'suffix' => ''],
            ]),
            'about_why_choose_us_title' => 'কেন Sattwik Foods-এর গাওয়া ঘি?',
            'about_why_choose_us' => $json([
                ['icon' => 'fa-solid fa-cow', 'title' => 'বিশ্বস্ত খামারের দুধ', 'description' => 'বাছাই করা খামারের গরুর দুধের মাখন থেকে তৈরি, তাই স্বাদ ও মান থাকে একই রকম।'],
                ['icon' => 'fa-solid fa-fire-flame-curved', 'title' => 'প্রচলিত পদ্ধতিতে তৈরি', 'description' => 'ধীরে জ্বাল দিয়ে তৈরি বলে পাওয়া যায় দানাদার গঠন আর গাওয়া ঘি-এর আসল ঘ্রাণ।'],
                ['icon' => 'fa-solid fa-leaf', 'title' => '১০০% প্রাকৃতিক', 'description' => 'কোনো কৃত্রিম রং, ফ্লেভার বা সংরক্ষক নেই — শুধুই খাঁটি গাওয়া ঘি।'],
                ['icon' => 'fa-solid fa-shield-halved', 'title' => 'নিরাপদ প্যাকেজিং', 'description' => 'স্বাস্থ্যসম্মত, বায়ুরোধী জারে প্যাক করা, যাতে ঘি থাকে টাটকা ও নিরাপদ।'],
                ['icon' => 'fa-solid fa-truck-fast', 'title' => 'সারা দেশে ডেলিভারি', 'description' => 'বিশ্বস্ত কুরিয়ারে ৬৪ জেলায় হোম ডেলিভারি।'],
                ['icon' => 'fa-solid fa-hand-holding-dollar', 'title' => 'ক্যাশ অন ডেলিভারি', 'description' => 'পণ্য হাতে পেয়ে মূল্য পরিশোধ করুন — কোনো ঝুঁকি ছাড়াই।'],
            ]),

            'contact_hero_title' => 'আমাদের সাথে যোগাযোগ করুন',
            'contact_hero_subtitle' => 'অর্ডার, ডেলিভারি বা আমাদের ঘি নিয়ে যেকোনো প্রশ্নে কল বা WhatsApp করুন, অথবা নিচের ফর্মে মেসেজ পাঠান।',
            'contact_hours' => 'প্রতিদিন সকাল ৯টা – রাত ১০টা',
            'contact_phone_2' => '',
            'contact_map_embed' => '', // FAYRO's Uttara map — add Sattwik's from Admin → Contact Page

            // Delivery charges from the client's landing-page design (৳80 / ৳120), no free-delivery threshold.
            'shipping_inside_label' => 'ঢাকার মধ্যে',
            'shipping_inside_fee' => '80',
            'shipping_outside_label' => 'ঢাকার বাইরে',
            'shipping_outside_fee' => '120',
            'free_shipping_threshold' => '0',
        ];
    }
}
