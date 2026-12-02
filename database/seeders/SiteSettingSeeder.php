<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    /**
     * Basic shop settings for a fresh install of Sattwik Foods.
     * SattwikFoodSeeder (run after this one) fills the rest: delivery charges,
     * About / Contact page text and the catalogue.
     */
    public function run(): void
    {
        $settings = [
            'site_description' => 'Sattwik Foods — বিশ্বস্ত খামারের দুধ থেকে তৈরি খাঁটি গাওয়া ঘি। স্বাদে ও ঘ্রাণে অতুলনীয়। সারা বাংলাদেশে হোম ডেলিভারি, ক্যাশ অন ডেলিভারি।',
            'facebook_url' => null,
            'instagram_url' => null,
            'twitter_url' => null,
            'app_store_url' => null,
            'google_play_url' => null,
            'contact_address' => '',
            'contact_phone' => '01337639039',
            'contact_email' => '',
            'quick_contact_enabled' => '1',
            'quick_phone_number' => '01337639039',
            'quick_whatsapp_number' => '01337639039',
            'free_shipping_threshold' => '0',
        ];

        foreach ($settings as $key => $value) {
            SiteSetting::set($key, $value);
        }
    }
}
