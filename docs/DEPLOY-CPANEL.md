# Sattwik Foods — cPanel-এ আপলোড (সরাসরি public_html-এ)

জিপটা **public_html-এর ভেতরে এক্সট্রাক্ট করার জন্য বানানো**। Terminal, composer, npm বা symlink কিছুই লাগবে না। ডেটাবেসও (SQLite) জিপের ভেতরে তৈরি করা আছে।

এক্সট্রাক্ট করার পর public_html-এ থাকবে:
```
public_html/
  index.php, .htaccess, .user.ini   ← সাইট চালু করার ফাইল
  build/, images/, sitemap.xsl      ← ডিজাইন (CSS/JS) আর ছবি
  storage/                          ← প্রোডাক্টের ছবি; অ্যাডমিন থেকে আপলোড করা ছবিও এখানে জমা হয়
  sattwik_app/                      ← মূল অ্যাপ (কোড, ডেটাবেস, .env) — বাইরে থেকে খোলা যায় না
```

## ১. PHP ঠিক করুন
cPanel → **Select PHP Version** (বা MultiPHP Manager) → **PHP 8.3** (বা 8.2)।
Extensions-এ টিক দিন: `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `gd`, `curl`, `intl`, `bcmath`, `zip`।

## ২. আপলোড ও এক্সট্রাক্ট
1. File Manager → **public_html** খুলুন। আগে থেকে থাকা `index.html` / `default.html` / পুরনো সাইটের ফাইল মুছে দিন (বা অন্য ফোল্ডারে সরিয়ে রাখুন)।
2. `Sattwik-Food-cpanel.zip` **public_html-এর ভেতরে** আপলোড করুন → ডান-ক্লিক → **Extract** → লোকেশন `/public_html`।
3. File Manager → Settings → **Show Hidden Files** চালু করে দেখুন `.htaccess`, `.user.ini` আর `sattwik_app/.env` আছে কিনা।
4. জিপ ফাইলটা মুছে দিন।

## ৩. পারমিশন (সাধারণত আগে থেকেই ঠিক থাকে)
সাইট খুললে কিছু ঠিক না থাকলে লাল বক্সে বলে দেবে কোনটা। তখন এগুলো **755** দিন, "Recurse into subdirectories" টিক দিয়ে:
`sattwik_app/storage`, `sattwik_app/bootstrap/cache`, `sattwik_app/database`, `storage`

## ৪. সাইট চালু
- সাইট: `https://আপনার-ডোমেইন`
- অ্যাডমিন: `https://আপনার-ডোমেইন/login` — ইমেইল `admin@gmail.com`, পাসওয়ার্ড `admin@gmail.com`
- **লগইন করেই পাসওয়ার্ড বদলান:** `https://আপনার-ডোমেইন/user/dashboard` → পাসওয়ার্ড বদলের অংশ।

## ৫. তারপর যা করবেন
- **https (SSL):** cPanel → **SSL/TLS Status** → **Run AutoSSL** (ডোমেইনের DNS কাজ করার পরেই হয়)। SSL হয়ে গেলে `.htaccess` নিজেই সব `http://` ভিজিটরকে `https://`-এ পাঠিয়ে দেয়।
- জিপের `.env` আগে থেকেই `sattwikfoods.com`-এর জন্য সাজানো: `APP_URL=https://sattwikfoods.com`, `SESSION_SECURE_COOKIE=true`। অন্য ডোমেইনে বসালে `APP_URL` বদলে দিন। SSL না থাকা কোনো হোস্টে বসালে `SESSION_SECURE_COOKIE=false` দিন, `.htaccess` থেকে "Always open the site on https" অংশটা মুছুন।
- **Cloudflare ব্যবহার করলে** `.env`-এ `TRUSTED_PROXIES=*`।
- **ইমেইল:** Admin → Settings → SMTP-তে মেইল সার্ভারের তথ্য দিলে অর্ডার কনফার্মেশন ইমেইল যাবে।
- **Steadfast, Meta Pixel, Telegram:** Admin → Settings থেকে key/ID বসান।

## ছবি আপলোড
- অ্যাডমিন থেকে বড় ছবি (ফোনের ৫–১০ MB) দিলেও কাজ করবে। জমা দেওয়ার আগে ব্রাউজার ছবিটা ছোট করে নেয় (২০০০ px পর্যন্ত, ~৩০০ KB), তারপর সার্ভার আরেকবার WebP বানায়।
- `.user.ini` আর `.htaccess` সার্ভারের আপলোড সীমা ৬৪ MB পর্যন্ত বাড়িয়ে দেয়, যাতে প্রোডাক্টের ভিডিও ফাইলও ওঠে। কোনো হোস্টিং এটা না মানলে cPanel → Select PHP Version → **Options**-এ `upload_max_filesize` = 64M আর `post_max_size` = 128M করে দিন।
- ছবি জমা হয় `public_html/storage/`-এ। এই ফোল্ডার মুছবেন না; ব্যাকআপে এটাও রাখবেন।

## ব্যাকআপ
পুরো সাইটের ডেটা দুই জায়গায়: `sattwik_app/database/database.sqlite` (অর্ডার, প্রোডাক্ট, সেটিংস) আর `storage/` (ছবি)। cPanel → Backup থেকে নিয়মিত ব্যাকআপ রাখুন।

## সমস্যা হলে
| যা দেখছেন | কারণ / সমাধান |
|---|---|
| লাল বক্স "সাইট চালু করার আগে এগুলো ঠিক করুন" | বক্সে যা লেখা সেটাই ঠিক করুন (PHP ভার্সন, extension বা permission), তারপর পেজ রিলোড করুন। |
| **500 Server Error** | `sattwik_app/storage/logs/laravel.log`-এর শেষ অংশ দেখুন; সাধারণত permission বা PHP extension। |
| **403 Forbidden / Index of /** | `index.php` বা `.htaccess` public_html-এ নেই — জিপ ঠিক public_html-এ এক্সট্রাক্ট হয়েছে কিনা দেখুন (ভুল করে `public_html/Sattwik-Food-cpanel/...` হলে ভেতরের সব এক ধাপ ওপরে সরান)। |
| পুরনো পেজ / "Coming soon" দেখায় | public_html-এ পুরনো `index.html` রয়ে গেছে — মুছে দিন। |
| ডিজাইন (CSS) নেই | `build` ফোল্ডার public_html-এ আছে কিনা দেখুন। |
| ঠিকানার পাশে **"Not secure"** / "doesn't support a secure connection" | SSL নেই: ওপরের মতো AutoSSL চালান। SSL থাকলেও দেখালে `public_html/.htaccess` পুরনো — নতুনটা দিন (এতে https-এ পাঠানোর নিয়ম আছে)। |
| লগইন করলে 419 / আবার লগইন পেজ | সাইট `https://` দিয়ে খুলছে কিনা দেখুন (SSL না থাকলে `.env`-এ `SESSION_SECURE_COOKIE=false`); ব্রাউজারের cookie মুছে আবার চেষ্টা করুন। |
| ছবি আপলোড হয় না / "আপলোড হয়নি" পেজ | ওপরের "ছবি আপলোড" অংশ দেখুন; `public_html/storage`-এর permission 755 কিনা দেখুন। |
| ছবি দেখায় না | `public_html/storage` ফোল্ডার আছে কিনা দেখুন। |

## নতুন জিপ বানানো (ডেভেলপারের জন্য)
কোড বদলানোর পর প্রজেক্ট ফোল্ডারে: `bash deploy/build-cpanel.sh` → `deploy-data/Sattwik-Food-cpanel.zip`।
এটা নতুন ডেটাবেস বানায়, তাই **চালু সাইটে পুরো জিপ আবার এক্সট্রাক্ট করবেন না** — তাতে অর্ডার আর সেটিংস মুছে যাবে। চালু সাইট আপডেট করতে শুধু বদলানো কোডের ফাইল দিন; `sattwik_app/database` আর `storage` হাত দেবেন না।
