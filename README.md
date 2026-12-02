# Sattwik-Food

**Sattwik Foods** — খাঁটি গাওয়া ঘি-এর অনলাইন শপ (স্বাদে ও ঘ্রাণে অতুলনীয়)।

Laravel 12 · Livewire · Tailwind CSS v4 (Vite) · Alpine.js · SQLite / MySQL

## যা আছে

- হোম পেজ, "গাওয়া ঘি" ল্যান্ডিং পেজ (একই পেজে অর্ডার ফর্ম, ক্যাশ অন ডেলিভারি), শপ, প্রোডাক্ট, কার্ট, চেকআউট
- আমাদের সম্পর্কে, যোগাযোগ, পলিসি পেজ
- অ্যাডমিন প্যানেল (`/admin`): অর্ডার, প্রোডাক্ট, ক্যাটাগরি, ব্যানার, রিপোর্ট, কুপন, সেটিংস
- Steadfast কুরিয়ার, ফ্রড চেকার, পেমেন্ট মেথড (COD / bKash / Nagad / Rocket / PipraPay)
- Facebook Pixel + Conversions API, GTM, SMTP ইমেইল, Telegram অর্ডার নোটিফিকেশন

## লোকাল সেটআপ

```bash
composer install
npm install
cp .env.example .env          # তারপর .env-এ ADMIN_EMAIL / ADMIN_PASSWORD দিন
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed    # অ্যাডমিন, সেটিংস, ঘি-এর প্যাক, ব্যানার, পলিসি পেজ
php artisan storage:link
php artisan serve             # http://127.0.0.1:8000
npm run dev                   # আরেকটা টার্মিনালে
```

লাইভে দেওয়ার আগে: `npm run build`, `.env`-এ `APP_ENV=production`, `APP_DEBUG=false`, সঠিক `APP_URL`,
আর অ্যাডমিনের একটা শক্ত পাসওয়ার্ড।

## সিডার

| সিডার | কাজ |
|---|---|
| `AdminUserSeeder` | `.env`-এর `ADMIN_EMAIL` / `ADMIN_PASSWORD` দিয়ে সুপার অ্যাডমিন |
| `SiteSettingSeeder` | যোগাযোগের নম্বর ও মৌলিক সেটিংস |
| `SattwikFoodSeeder` | গাওয়া ঘি ক্যাটাগরি, ২৫০/৫০০ গ্রাম প্যাক, হিরো ব্যানার, ডেলিভারি চার্জ, About/Contact লেখা |
| `SattwikPagesSeeder` | Privacy, Terms, Return & Refund পেজ |

> `.env`, ডাটাবেস (`database/*.sqlite`) আর `storage/backups` কখনো git-এ যাবে না।
