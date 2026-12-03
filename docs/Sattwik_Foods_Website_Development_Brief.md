# সিদ্ধান্ত — কী করব, কী যেমন আছে থাকবে, কী বাদ

> ৩ ডিসেম্বর ২০২৬, ব্রিফ আর নিচের টেবিল দেখে মালিকের সিদ্ধান্ত।

## 🛠️ যা করতে হবে — ✅ ১১টাই করা হয়েছে (৩ ডিসেম্বর ২০২৬)

কোথায় পাবেন: Admin → **Combo Offers**, **Landing Pages**, **FAQ** (সাইডবারে নতুন); সাইটে `/products` (কম্বো অফার ফিল্টারসহ), `/faq`, `/track-order`, `/gawa-ghee`।

| # | কাজ | বিস্তারিত |
|---|---|---|
| ১ | **রং ঠিক করা** | ব্রিফ অনুযায়ী Heritage Crimson `#A51D2D` আর Antique Gold। |
| ২ | **কম্বো অফার** | অ্যাডমিনে "কম্বো অফার" নামে আলাদা অপশন। একটা কম্বোতে ২–৩টা পণ্য যোগ করা যাবে। পণ্যগুলোর রেগুলার দাম মিলিয়ে মোট দাম দেখাবে, আর একসাথে কিনলে কত টাকা ছাড় সেটাও দেখাবে। হোম পেজে কম্বো দেখানোর দরকার নেই। প্রোডাক্ট পেজে "কম্বো অফার" নামে একটা ফিল্টার থাকবে; চাপলে শুধু কম্বোগুলো দেখাবে। |
| ৩ | **প্রোডাক্ট পেজের URL** | `/shop` বদলে `/products`। |
| ৪ | **ল্যান্ডিং/ক্যাম্পেইন পেজ ডাইনামিক** | গাওয়া ঘি-এর ল্যান্ডিং পেজ যে সিস্টেমে আছে সেভাবেই থাকবে, শুধু অ্যাডমিন থেকে বানানো আর এডিট করা যাবে। প্রতিটা পেজ চালু/বন্ধ করার অপশন থাকবে, আর মেনুতে দেখাবে কি না সেটা ঠিক করার অপশনও থাকবে। |
| ৫ | **অর্ডার ট্র্যাক পেজের URL** | ব্রিফ অনুযায়ী `/track-order` (এখনকার ট্র্যাক পেজটাই থাকবে, শুধু ঠিকানা ঠিক করা; পুরনো `/track` লিংক নতুনটায় নিয়ে যাবে)। |
| ৬ | **FAQ** | সাইটে FAQ পেজ, আর অ্যাডমিনে FAQ যোগ, এডিট আর মুছে ফেলার পেজ। |
| ৭ | **প্রোডাক্টের বিবরণে প্লেসহোল্ডার** | আলাদা ঘর লাগবে না। প্রোডাক্ট যোগ করার সময় Description ঘরে প্লেসহোল্ডার হিসেবে তিনটা অংশ লেখা থাকবে: প্রোডাক্টের তথ্য, ব্র্যান্ড স্টোরি, ব্যবহার। অ্যাডমিন নিজে সেখানে লিখবে। বিবরণ লেখার অপশন ঠিকমতো কাজ করে কি না যাচাই করা। |
| ৮ | **প্রোডাক্টে ভিডিও** | প্রোডাক্ট যোগ করার সময় YouTube লিংক দেওয়া যাবে, আর প্রোডাক্ট পেজে ভিডিওটা সুন্দরভাবে দেখাবে। |
| ৯ | **চেকআউটের ঘর ব্রিফ অনুযায়ী** | পুরো নাম, মোবাইল নম্বর, জেলা, থানা/উপজেলা, এলাকা, সম্পূর্ণ ঠিকানা, আর ঐচ্ছিক ডেলিভারি নির্দেশনা। |
| ১০ | **অর্ডার কনফার্মেশন ইমেইল যাচাই** | SMS লাগবে না। কনফার্মেশন যায় ইমেইলে (এটা আগে থেকেই বানানো); পুরো ব্যবস্থাটা ভালোভাবে পরীক্ষা করা। |
| ১১ | **৩টা রোল ঠিকঠাক করা** | নতুন রোল লাগবে না। Super Admin, Admin, Staff — এই তিনটাই থাকবে, এগুলোর অনুমতি ঠিকমতো কাজ করছে কি না দেখে নিখুঁত করা। |

## ✅ যেমন আছে তেমনই থাকবে

| বিষয় | সিদ্ধান্ত |
|---|---|
| হোমে পরিমাণ (+/−) বাছাই | দরকার নেই; হোমের "কার্টে যোগ" বাটনই যথেষ্ট |
| হোমপেজ URL | ঠিক আছে |
| bKash, Nagad, Rocket পেমেন্ট | যেভাবে আছে সেভাবেই |
| ইনভেন্টরি | সহজ রাখা: প্রোডাক্ট যোগ করার সময় স্টক দেওয়া, কেউ কিনলে স্টক কমে যাবে (এটা আগে থেকেই কাজ করে); এর বেশি কিছু লাগবে না |
| Steadfast কুরিয়ার + ম্যানুয়াল কুরিয়ার/ট্র্যাকিং | যেমন আছে |
| Meta Pixel সেটআপ | যেমন আছে |
| সব অর্ডার এক জায়গায় (Admin → Orders) | যেমন আছে |
| হোস্টিং | মালিক নিজে দেখবেন |

## ❌ বাদ — লাগবে না

- ভবিষ্যতে ইংরেজি বা দ্বিভাষিক সাইট
- ক্যাম্পেইন-ভিত্তিক ট্র্যাকিং, UTM ট্র্যাকিং, ক্যাম্পেইন পারফরম্যান্স (এগুলো ডিজিটাল মার্কেটিংয়ের কাজ)
- ডুপ্লিকেট অর্ডার ঠেকানো (একই অর্ডার দুবার হলেও সমস্যা নেই)
- SMS নোটিফিকেশন
- শিপিং লেবেল প্রিন্ট
- প্রতিটা স্ট্যাটাস বদলের লগ
- স্টক ইন/আউট রেকর্ড, ব্যাচ ও মেয়াদ ট্র্যাকিং ইত্যাদি জটিল ইনভেন্টরি
- কাস্টমার সেগমেন্টেশন, নিয়ন্ত্রিত এক্সপোর্ট
- Pathao, REDX কুরিয়ার
- কুরিয়ার/COD হিসাব মেলানো (reconciliation)
- কাস্টমার, ইনভেন্টরি, ডেলিভারি পারফরম্যান্স রিপোর্ট
- ব্রিফের ৬টা নতুন রোল
- অ্যাডমিনের টু-ফ্যাক্টর (2FA)
- অডিট লগ
- Core Web Vitals মাপা

---

# ব্রিফ বনাম আমাদের সাইট — কী আছে, কী নেই, কী বেশি আছে

> ৪ ডিসেম্বর ২০২৬-এর লোকাল সাইট (http://localhost:8002) অনুযায়ী, ওপরের ১১টা কাজ শেষ হওয়ার পরে।
> ✅ আছে · ⚠️ আংশিক আছে · ❌ নেই · 🚫 লাগবে না (মালিকের সিদ্ধান্ত)

## ১. ব্রিফে যা চাওয়া হয়েছে

| বিভাগ | ব্রিফে যা চাওয়া | অবস্থা | আমাদের সাইটে |
|---|---|:---:|---|
| **ব্র্যান্ড** | আসল লোগো, প্যাকেজিং ছবি | ✅ | ইংরেজি ও বাংলা লোগো, জারের ছবি |
| | রঙ Crimson #A51D2D + Antique Gold, ক্রিম ব্যাকগ্রাউন্ড | ✅ | Heritage Crimson #A51D2D + Antique Gold #C8A24B + ক্রিম |
| | ট্যাগলাইন, বাংলা-ফার্স্ট | ✅ | "স্বাদে ও ঘ্রাণে অতুলনীয়", পুরো সাইট বাংলায় |
| | ভবিষ্যতে ইংরেজি/দ্বিভাষিক | 🚫 | দ্বিভাষিক সাইট লাগবে না |
| **প্রোডাক্ট** | গাওয়া ঘি ২৫০ গ্রাম ৳৪৫০, ৫০০ গ্রাম ৳৮৫০ | ✅ | দুটোই আছে, সঠিক দামে |
| | অ্যাডমিন থেকে নতুন প্রোডাক্ট, ক্যাটাগরি, সাইজ | ✅ | আছে (পরীক্ষা করা) |
| | বান্ডেল / কম্বো প্যাক | ✅ | Admin → Combo Offers: ২–৪টা পণ্য, রেগুলার দাম, ছাড়, "আপনি বাঁচাচ্ছেন"; পণ্যগুলোর স্টক থেকেই কম্বোর স্টক |
| **পেজ ও URL** | `/` হোম | ✅ | আছে |
| | `/products` প্রোডাক্ট তালিকা | ✅ | `/products`, সাথে "কম্বো অফার" ফিল্টার; পুরনো `/shop` লিংক নিজে থেকে নতুনটায় যায় |
| | `/gawa-ghee` | ✅ | আছে (অ্যাডমিন থেকে বানানো ল্যান্ডিং পেজ, একই পেজে অর্ডার) |
| | `/offer` প্রমোশনাল ক্যাম্পেইন পেজ | ✅ | Admin → Landing Pages থেকে যেকোনো ঠিকানায় (যেমন `/offer`) ক্যাম্পেইন পেজ বানানো যায় |
| | `/cart`, `/checkout`, `/contact`, `/admin` | ✅ | আছে |
| | `/track-order` | ✅ | `/track-order`; পুরনো `/track` লিংক নিজে থেকে নতুনটায় যায় |
| | অর্ডার কনফার্মেশন, About, Privacy, Terms, Return & Refund | ✅ | আছে |
| | FAQ পেজ, আলাদা Delivery Policy পেজ | ⚠️ | FAQ পেজ `/faq` আছে (Admin → FAQ); আলাদা Delivery Policy পেজ নেই (Admin → Pages থেকে বানানো যায়) |
| **হোমপেজ** | হেডারে লোগো, মেনু, হটলাইন, WhatsApp, কার্ট, অর্ডার বাটন | ✅ | আছে (ওপরের লাল বারে হটলাইন ও WhatsApp) |
| | হিরো: ছবি, বাংলা হেডলাইন, ট্যাগলাইন, অর্ডার বাটন | ✅ | ব্যানার ছবি দিয়ে |
| | প্যাক কার্ড, দাম, কার্টে যোগ, সরাসরি অর্ডার | ✅ | আছে |
| | হোমেই পরিমাণ (+/−) বাছাই | 🚫 | দরকার নেই; হোমের "কার্টে যোগ" বাটনই যথেষ্ট (ল্যান্ডিং ও প্রোডাক্ট পেজে আছে) |
| | প্রোডাক্ট তথ্য, ব্র্যান্ড স্টোরি, ব্যবহার/রেসিপি | ✅ | প্রোডাক্টের Description-এ তিনটা অংশের প্লেসহোল্ডার, অ্যাডমিন নিজে লিখবে; "কেন আমাদের ঘি" ও "রান্নায় স্বাদ" হোমে |
| | কাস্টমার রিভিউ, FAQ, হোমে অর্ডার ফর্ম | ⚠️ | FAQ `/faq` পেজে আর ল্যান্ডিং পেজে; হোমে রিভিউ, FAQ আর অর্ডার ফর্ম নেই (অর্ডার ফর্ম ল্যান্ডিং পেজে) |
| **ল্যান্ডিং পেজ** | একই পেজে অর্ডার ফর্ম, মোবাইলে স্থির অর্ডার বাটন | ✅ | আছে |
| | একাধিক ক্যাম্পেইন পেজ, অ্যাডমিন থেকে বানানো/কপি/বন্ধ করা | ✅ | Admin → Landing Pages: বানানো, এডিট, কপি, চালু/বন্ধ, মেনুতে দেখানো |
| | ভিডিও, প্রমো দাম, কম্বো, টেস্টিমোনিয়াল, FAQ | ⚠️ | প্রমো দাম, কম্বো প্যাক আর FAQ আছে; ভিডিও (শুধু প্রোডাক্ট পেজে) আর টেস্টিমোনিয়াল নেই |
| | ক্যাম্পেইন-ভিত্তিক ট্র্যাকিং | 🚫 | ডিজিটাল মার্কেটিংয়ের কাজ |
| | সব অর্ডার একই অর্ডার সিস্টেমে | ✅ | আছে |
| **অর্ডার প্রক্রিয়া** | কার্ট চেকআউট + সরাসরি অর্ডার, রেজিস্ট্রেশন ছাড়া | ✅ | তিনভাবেই অর্ডার হয় (পরীক্ষা করা) |
| | ডেলিভারি চার্জ নিজে হিসাব, ইউনিক অর্ডার নম্বর | ✅ | ঢাকা ৳৮০ / বাইরে ৳১২০ (জেলা দেখে), নম্বর SF… |
| | নাম, মোবাইল, জেলা, থানা/উপজেলা, এলাকা, ঠিকানা, নির্দেশনা | ✅ | চেকআউট আর ল্যান্ডিং ফর্ম দুটোতেই সব ঘর; এলাকা অর্ডার, ইনভয়েস, ইমেইল আর কুরিয়ারে দেখায় |
| | বাংলাদেশি মোবাইল নম্বর যাচাই, স্টক যাচাই | ✅ | আছে |
| | ডুপ্লিকেট অর্ডার ঠেকানো | 🚫 | লাগবে না (রেট লিমিট আর ফ্রড চেকার আছে) |
| | অর্ডার কনফার্মেশন নোটিফিকেশন | ✅ | স্ক্রিনে আর ইমেইলে (Admin → SMTP সেট করলে যায়); SMS লাগবে না |
| | অ্যাডমিন থেকে ডেলিভারি চার্জ বদলানো | ✅ | Settings → Delivery |
| **পেমেন্ট** | ক্যাশ অন ডেলিভারি (Phase 1) | ✅ | চালু |
| | bKash, Nagad, কার্ড (Phase 2) | ⚠️ | bKash/Nagad/Rocket ম্যানুয়াল (TrxID) ও PipraPay গেটওয়ে আছে, বন্ধ রাখা; সরাসরি কার্ড গেটওয়ে নেই (সিদ্ধান্ত: যেমন আছে থাকবে) |
| | পেমেন্ট স্ট্যাটাস, ট্রানজেকশন রেফারেন্স | ✅ | আছে |
| **অ্যাডমিন: ড্যাশবোর্ড** | মোট অর্ডার, স্ট্যাটাস অনুযায়ী সংখ্যা, আয়, কম স্টক | ✅ | আছে |
| | আজকের অর্ডার, COD পাওনা, গড় অর্ডার, ক্যাম্পেইন পারফরম্যান্স | ⚠️ | রিপোর্টে গড় অর্ডার আছে; আজকের অর্ডার/COD পাওনা নেই; ক্যাম্পেইন পারফরম্যান্স লাগবে না |
| | দৈনিক/সাপ্তাহিক/মাসিক/কাস্টম তারিখ ফিল্টার | ✅ | রিপোর্ট পেজে |
| **অ্যাডমিন: অর্ডার** | দেখা, খোঁজা, ফিল্টার, ম্যানুয়াল অর্ডার, এডিট | ✅ | আছে (মোবাইলে কার্ড আকারে) |
| | স্ট্যাটাস বদল, কুরিয়ার, অভ্যন্তরীণ নোট, ইনভয়েস, এক্সপোর্ট | ✅ | আছে |
| | শিপিং লেবেল প্রিন্ট | 🚫 | লাগবে না |
| | প্রতিটা স্ট্যাটাস বদলের লগ | 🚫 | লাগবে না |
| | স্ট্যাটাস: New, Confirmed, Processing, Packed, Dispatched, Delivered, Cancelled, On hold, Returned, Failed delivery, Refunded | ⚠️ | আছে ৬টা: Pending, Processing, Shipped, Delivered, Cancelled, Returned |
| **অ্যাডমিন: প্রোডাক্ট** | যোগ/এডিট/বন্ধ, ছবি, ক্যাটাগরি, ভ্যারিয়েন্ট, SKU, প্রমো দাম, SEO | ✅ | আছে, সাথে YouTube ভিডিও লিংক |
| | কম্বো অফার | ✅ | Admin → Combo Offers |
| **অ্যাডমিন: ইনভেন্টরি** | প্রোডাক্ট/ভ্যারিয়েন্ট স্টক, অর্ডারে কমে, বাতিলে ফেরত | ✅ | আছে, কম্বোর ভেতরের পণ্যের স্টকসহ (পরীক্ষা করা) |
| | কম স্টক সতর্কতা, স্টক শেষে অর্ডার বন্ধ | ✅ | আছে |
| | স্টক ইন/আউট রেকর্ড, অ্যাডজাস্টমেন্ট ইতিহাস | 🚫 | ইনভেন্টরি সহজ থাকবে |
| | ব্যাচ ও মেয়াদ (expiry) ট্র্যাকিং, ফেরত পণ্য যাচাই করে স্টকে তোলা | 🚫 | ইনভেন্টরি সহজ থাকবে |
| **অ্যাডমিন: কাস্টমার** | কাস্টমার তালিকা, অর্ডার ইতিহাস | ⚠️ | শুধু রেজিস্টার করা কাস্টমার; গেস্ট ক্রেতারা তালিকায় আসে না |
| | বারবার কেনা কাস্টমার, বাতিল/ফেরতের ইতিহাস | ⚠️ | ফ্রড চেকারে ফোন নম্বর ধরে ইতিহাস দেখা যায় |
| | সেগমেন্টেশন, নিয়ন্ত্রিত এক্সপোর্ট | 🚫 | লাগবে না |
| **অ্যাডমিন: কুরিয়ার** | Steadfast | ✅ | বুকিং, স্ট্যাটাস, webhook, ব্যালেন্স (API key দিলে চালু) |
| | Pathao, REDX | 🚫 | লাগবে না |
| | ম্যানুয়াল কুরিয়ার নাম ও ট্র্যাকিং নম্বর | ✅ | আছে |
| | কুরিয়ার সেটেলমেন্ট / COD হিসাব মেলানো | 🚫 | লাগবে না |
| **অ্যাডমিন: মার্কেটিং** | কুপন, প্রমো দাম, ফ্রি ডেলিভারি, ব্যানার, রিভিউ ম্যানেজ | ✅ | আছে |
| | ক্যাম্পেইন ল্যান্ডিং পেজ, বান্ডেল, ক্যাম্পেইন রিপোর্ট | ✅ | ল্যান্ডিং পেজ আর কম্বো আছে; ক্যাম্পেইন রিপোর্ট লাগবে না |
| **অ্যাডমিন: কনটেন্ট** | ব্যানার, About, যোগাযোগ, পলিসি, টেস্টিমোনিয়াল, ফুটার | ✅ | অ্যাডমিন থেকে বদলানো যায় |
| | হোম ও ল্যান্ডিং পেজের লেখা (হেডলাইন, পয়েন্ট) | ⚠️ | ল্যান্ডিং পেজের সব লেখা আর ছবি অ্যাডমিন থেকে বদলানো যায়; হোমের লেখা এখনো কোডে |
| | FAQ ম্যানেজ | ✅ | Admin → FAQ: যোগ, এডিট, মুছে ফেলা, ক্রম, চালু/বন্ধ |
| **অ্যাডমিন: রিপোর্ট** | বিক্রি, অর্ডার, প্রোডাক্ট-ভিত্তিক, এলাকা, CSV এক্সপোর্ট | ✅ | আছে (হিসাব মিলিয়ে দেখা) |
| | কাস্টমার, ইনভেন্টরি, ডেলিভারি পারফরম্যান্স, COD মেলানো, ক্যাম্পেইন রিপোর্ট | 🚫 | লাগবে না |
| **অ্যাডমিন: রোল** | ৬টা রোল (Super Admin, Store Manager, Order/Warehouse/Accounts/Marketing Executive) | ✅ | ৬টা লাগবে না; ৩টা রোল ঠিক করা: Super Admin সব, Admin সেটিংস ও স্টাফ ছাড়া পুরো দোকান, Staff শুধু অর্ডার ও কাস্টমার সার্ভিস (পরীক্ষা করা) |
| **ট্র্যাকিং** | Meta Pixel + Conversions API, ডুপ্লিকেট বাদ, ৫টা ইভেন্ট | ✅ | আছে (ID দিলে চালু) |
| | GA4, GTM, Search Console | ✅ | সেটিংসে ঘর আছে |
| | UTM ট্র্যাকিং, ক্যাম্পেইন অ্যাট্রিবিউশন, কুকি সম্মতি | 🚫 | UTM আর ক্যাম্পেইন ট্র্যাকিং লাগবে না; কুকি সম্মতির ব্যানারও নেই |
| | ল্যান্ডিং পেজের অর্ডারে ব্রাউজার Purchase ইভেন্ট | ⚠️ | শুধু সার্ভার থেকে (CAPI) যায় |
| **যোগাযোগ** | হটলাইন ০১৩৩৭৬৩৯০৩৯, WhatsApp সাপোর্ট | ✅ | আছে |
| | অর্ডার কনফার্মেশন SMS, স্ট্যাটাস/শিপমেন্ট নোটিফিকেশন | 🚫 | SMS লাগবে না; কনফার্মেশন ইমেইলে |
| | ইমেইল কনফার্মেশন, অ্যাডমিনকে নতুন অর্ডারের খবর | ✅ | ইমেইল + Telegram (SMTP/বট সেট করলে) |
| **মোবাইল** | মোবাইল-ফার্স্ট, স্থির অর্ডার বাটন, লগইন ছাড়া অর্ডার | ✅ | আছে |
| | Facebook/Instagram-এর ভেতরের ব্রাউজারে পরীক্ষা | ⚠️ | পরীক্ষা করা হয়নি |
| **টেকনিক্যাল** | Laravel (Option B) | ✅ | Laravel 12 |
| **হোস্টিং** | হোস্টিং, SSL, ব্যাকআপ, স্টেজিং, মনিটরিং | 🚫 | মালিক নিজে দেখবেন (GitHub-এ কোড আর Coolify-র nginx টেমপ্লেট আছে) |
| **সিকিউরিটি** | পাসওয়ার্ড হ্যাশিং, CSRF/XSS/SQL সুরক্ষা, সার্ভারে দাম যাচাই, রেট লিমিট | ✅ | আছে |
| | অ্যাডমিনের জন্য টু-ফ্যাক্টর (2FA) | 🚫 | লাগবে না |
| | অডিট লগ (কে কী বদলাল) | 🚫 | লাগবে না |
| **SEO** | সুন্দর URL, এডিটযোগ্য টাইটেল/ডেসক্রিপশন, sitemap, robots, structured data, শেয়ার প্রিভিউ | ✅ | আছে (ল্যান্ডিং পেজেরও আলাদা টাইটেল/ডেসক্রিপশন) |
| | ছবি অপ্টিমাইজ, lazy loading | ✅ | আছে |
| | Core Web Vitals মাপা | 🚫 | লাগবে না |
| **ডেলিভারেবল** | সোর্স কোড, README | ⚠️ | GitHub-এ কোড + README আছে; অ্যাডমিন ম্যানুয়াল, ডিপ্লয় গাইড নেই |
| **লঞ্চের আগে** | ডেমো ডেটা, বানানো রিভিউ সরানো | ✅ | FAYRO-র সব ডেমো ডেটা মুছে ফেলা হয়েছে |

## ২. ব্রিফে নেই, কিন্তু আমাদের সাইটে বেশি আছে

| ফিচার | কী করে |
|---|---|
| কাস্টমার অ্যাকাউন্ট (রেজিস্ট্রেশন, OTP, লগইন, অর্ডার ইতিহাস) | ব্রিফে এটা Phase 3-এ রাখা; আমাদের আগেই আছে (ঐচ্ছিক) |
| হোলসেল পোর্টাল (হোলসেলার আবেদন, লগইন, ক্যাটালগ, অর্ডার) | ব্রিফে Phase 3-এ রাখা; আমাদের আগেই আছে |
| ফ্রড চেকার | আগে পার্সেল না নেওয়া নম্বরের অর্ডার নিজে থেকে আলাদা করে, নম্বর ব্লক করা যায় |
| অসম্পূর্ণ অর্ডার (Incomplete Orders) | চেকআউটে ফোন নম্বর দিয়ে অর্ডার শেষ না করলে অ্যাডমিনে দেখায় |
| Telegram-এ নতুন অর্ডারের নোটিফিকেশন | অর্ডার এলেই মালিকের Telegram-এ খবর |
| PipraPay অনলাইন গেটওয়ে + bKash/Nagad/Rocket ম্যানুয়াল পেমেন্ট | ব্রিফে Phase 2; আগেই বানানো, এখন বন্ধ |
| উইশলিস্ট | কাস্টমার পছন্দের প্রোডাক্ট সেভ করতে পারে |
| ব্র্যান্ড ম্যানেজমেন্ট | প্রোডাক্টের ব্র্যান্ড আলাদা করে রাখা |
| অফার / ফ্ল্যাশ সেল পেজ (`/offers`) | ছাড়ের প্রোডাক্ট আর কাউন্টডাউন |
| সাইটে সার্চ | প্রোডাক্ট খোঁজার ঘর (পুরনো হেডারে; নতুন হেডারে দেখানো হয়নি) |
| Same-day delivery অপশন | সেটিংস থেকে চালু করা যায় |
| Quick Contact ফ্লোটিং বাটন | Messenger / WhatsApp / কল |
| স্টাফ ম্যানেজমেন্ট + Laravel লগ ভিউয়ার | অ্যাডমিন থেকে স্টাফ যোগ, এরর লগ দেখা |
| প্রোডাক্টের "Sales/Rating metrics" (optimized মোড) | বিক্রি/রেটিং সংখ্যা কৃত্রিমভাবে বাড়িয়ে দেখানোর ব্যবস্থা — ব্রিফ অনুযায়ী বানানো রিভিউ চলবে না, তাই এটা বন্ধ রাখতে হবে (এখন বন্ধ) |

---

# Website development brief — SATTWIK FOODS

**Premium Food E-commerce & Business Management Platform**

| Project details | Confirmed scope |
|---|---|
| Domain | www.sattwikfoods.com |
| Market | Bangladesh |
| Project | Full-stack e-commerce website with administration panel |
| Prepared | December 2026 |

---

## 1. Project overview

Sattwik Foods intends to develop a premium, mobile-first e-commerce website that allows customers to purchase food products directly from the brand. The website must combine a professional brand presence with a conversion-focused, single-page ordering experience optimized for Facebook, Instagram and digital advertising campaigns. Initially focus on Sattwik Gawa Ghee, with the ability to introduce additional products and categories without rebuilding the website.

## 2. Project objectives

- Establish the official digital presence of Sattwik Foods.
- Generate direct-to-consumer online sales.
- Convert social media advertising traffic into orders.
- Provide simple purchasing without mandatory registration.
- Centralize order, inventory, customer and delivery management.
- Enable accurate marketing performance measurement.
- Build a scalable foundation for future business expansion.

## 3. Website reference

**Functional reference:** https://ananya.com.bd/gheericeoffer/

Study the direct-response selling structure, product selection and single-page checkout. Retain Sattwik Foods' approved visual identity, website layout, product packaging and brand personality. Do not visually copy the reference website.

## 4. Brand identity & design guidelines

| Element | Requirement |
|---|---|
| Master logo | Original locked Sattwik Foods logo |
| Primary colour | Heritage Crimson — `#A51D2D` |
| Secondary colour | Antique Gold |
| Background | Warm ivory and cream |
| Personality | Premium, traditional, elegant and trustworthy |
| Typography | Heritage-style English typography and legible Bengali fonts |
| Packaging | Original approved golden labels and transparent jar lids |
| Tagline | স্বাদে ও ঘ্রাণে অতুলনীয় |
| Language | Bengali first; English with future bilingual support |

Approved desktop and mobile mockups are the primary visual references. Do not modify, recreate or reinterpret the finalized logo or product packaging. Use only approved brand assets and photographs.

## 5. Initial product catalogue

| Product | Pack size | Selling price (BDT) |
|---|---|---|
| Sattwik Gawa Ghee | 250g | 450 |
| Sattwik Gawa Ghee | 500g | 850 |

Only Gawa Ghee is available at launch. Administrators must independently manage future products, categories, sizes, bundles and discounts.

## 6. Website architecture

Hybrid e-commerce: main brand website, dedicated product and promotional landing pages, centralized backend.

| Page | Proposed URL |
|---|---|
| Homepage | `/` |
| Product listing | `/products` |
| Gawa Ghee product details | `/gawa-ghee` |
| Promotional campaign | `/offer` |
| Cart | `/cart` |
| Checkout | `/checkout` |
| Order tracking | `/track-order` |
| Contact | `/contact` |
| Admin panel | `/admin` |

Additional pages: order confirmation, About Sattwik Foods, FAQs, delivery policy, return and refund policy, privacy policy, and terms and conditions.

## 7. Homepage design requirements

### Header
- Original logo, navigation, hotline, WhatsApp contact, cart indicator and prominent order button.

### Hero
- Approved product photographs, Bengali headline, tagline, product highlights and clear order CTA.
- Premium rural and food-inspired visual direction.

### Product section
- 250g and 500g variants, actual packaging visuals, selling prices, pack selection, quantity controls, add-to-cart and direct-order buttons.

### Supporting sections
- Product information, brand story, quality commitment, product usage and recipe inspiration.
- Genuine reviews, FAQs, direct-order form, support and legal/contact footer.

All product claims, certification marks, reviews and promotional statements require approval before publication.

## 8. Promotional landing pages

Support multiple independent campaign pages sharing the central backend.

- Custom hero banners, campaign headlines, product photographs and videos.
- Product variants, promotional prices and combo packages.
- Genuine testimonials and FAQs.
- Single-page order form and sticky mobile order button.
- Campaign-specific tracking, custom URLs and Meta advertising integration.
- Admin can create, duplicate, edit, publish and deactivate landing pages.
- All campaign orders enter the central order management system.

## 9. Customer ordering experience

Support conventional cart checkout and direct ordering from promotional landing pages.

### Direct-order process
1. Select product pack and quantity.
2. Enter contact information and delivery location.
3. Automatically calculate delivery charges.
4. Review total payable and select payment method.
5. Confirm order; generate unique order number.
6. Receive order in admin dashboard.

### Required customer information
Full name, mobile number, district, thana or upazila, area, complete delivery address and optional delivery instructions. Customer registration is not mandatory.

### Checkout requirements
- Bangladesh mobile number validation.
- Automatic totals and product quantity validation.
- Inventory availability verification and duplicate-order prevention.
- Order confirmation notification.
- Clear display of all applicable charges.
- Admin-configurable delivery charges.

## 10. Payment system

- **Phase 1:** cash on delivery.
- **Phase 2:** bKash, Nagad, debit/credit cards and other approved online payment methods.

Use authorized payment gateways and verified transaction callbacks. Maintain payment status, transaction references and refund records. Do not store sensitive card information directly.

## 11. Admin panel

Provide a comprehensive, secure, mobile-responsive administration panel.

### A. Business dashboard
- Total and today's orders; pending, confirmed, dispatched, delivered, cancelled and returned orders.
- Total delivered sales, COD receivables, average order value, bestselling products, low-stock alerts and campaign performance.
- Daily, weekly, monthly and custom date filters.

### B. Order management
- View, search and filter incoming orders; create manual orders; edit customer information.
- Confirm/cancel orders, update status, assign couriers and add internal notes.
- Print invoices and shipping labels, export orders and view complete history.
- Log all status changes.

**Order statuses:** New → Confirmed → Processing → Packed → Dispatched → Delivered.
**Additional statuses:** Cancelled, On hold, Returned, Failed delivery and Refunded.

### C. Product management
- Add, edit and deactivate products; upload approved photographs; create categories and variants.
- Set SKU codes, regular and promotional prices, descriptions, combo offers, availability and SEO information.

### D. Inventory management
- Product and variant stock; stock-in and stock-out records; automatic reservation and deduction at the appropriate order stage.
- Release reserved stock on cancellation; low-stock notifications and out-of-stock restrictions.
- Inventory adjustment history, batch and expiry tracking where applicable.
- Inspect returned products before restocking.

### E. Customer management
- Customer database, contact details, addresses, order history and total purchases.
- Repeat customer identification, cancellation/return history, segmentation and controlled export.
- Restrict customer information to authorized personnel.

### F. Delivery & courier management
Support future API integrations with Steadfast Courier, Pathao Courier and REDX.
- Courier booking, consignment recording and shipment tracking.
- Delivery charges, COD amount tracking, failed deliveries and return monitoring.
- Courier settlement reconciliation; manual processing when APIs are unavailable.

### G. Marketing & promotions
- Discount coupons, promotional prices, campaign landing pages, bundles, free delivery and campaign dates.
- Homepage banners, campaign performance reports and genuine customer review management.

### H. Content management
- Admin-editable homepage banners, product information, brand story, FAQs, contact information, policies, promotional images, testimonials and footer content.
- Protect core brand assets from unauthorized changes.

### I. Reports & analytics
- Sales, order, product-wise sales, customer, inventory and delivery performance reports.
- Payment and COD reconciliation, campaign sales, cancellations and returns.
- CSV or Excel-compatible exports.

### J. User roles & permissions

| Role | Access |
|---|---|
| Super Admin | Full system access |
| Store Manager | Products, inventory and orders |
| Order Executive | Order confirmation and customer service |
| Warehouse Executive | Stock and packing |
| Accounts Executive | Payment, COD and financial reports |
| Marketing Executive | Campaigns, content and analytics |

Super Admin can manage permissions and deactivate accounts.

## 12. Digital marketing & tracking

- Meta Pixel and Meta Conversions API; Google Analytics 4; Google Tag Manager; Google Search Console; UTM tracking.
- Events: PageView, ViewContent, AddToCart, InitiateCheckout and Purchase.
- Purchase events include correct order value, currency, product details and unique order ID.
- Deduplicate browser/server events; record campaign attribution where available; implement appropriate privacy and consent controls.

## 13. Customer communication

- Order confirmation SMS, WhatsApp support, order status and shipment tracking notifications.
- Email confirmations where applicable and internal new-order notifications.

**Customer support hotline:** 01337639039. Automated messaging depends on selected providers and approved credentials.

## 14. Mobile-first development

- Responsive mobile, tablet and desktop layouts; fast-loading images; readable Bengali text; touch-friendly controls.
- Sticky order button, minimal checkout steps, optimized order form, no unnecessary pop-ups or mandatory login.
- Compatibility with Facebook and Instagram in-app browsers and common Android and iOS devices.

## 15. Technical requirements

Developer may propose a suitable technology stack subject to approval.

- **Option A:** WordPress and WooCommerce with customized landing pages and order management.
- **Option B:** custom full-stack development using suitable frontend, Laravel or Python backend and production database.

Evaluate ease of administration, development and maintenance cost, security, performance, third-party integration, scalability and long-term ownership. Avoid proprietary developer-controlled systems that prevent migration.

## 16. Hosting & domain

Domain purchased: www.sattwikfoods.com. Hosting has not yet been purchased. Developer must recommend an appropriate package and quote recurring expenses separately.

- SSL/HTTPS, reliable infrastructure, automated database backups and secure file storage.
- Staging, server monitoring, error logging, recovery mechanism and resource upgrades.
- Domain, hosting account, database and administrative credentials remain under Sattwik Foods ownership.

## 17. Security requirements

- Secure authentication, two-factor authentication for privileged admins, role-based access and secure password hashing.
- Protection against SQL injection, XSS and CSRF; server-side price/inventory validation.
- Rate limiting, checkout spam protection and secure sessions.
- Regular updates, automated backups, audit logs, customer data protection and secure API credential management.
- Complete security testing before commercial launch.

## 18. SEO & performance

- Search-friendly URLs, editable titles and descriptions, XML sitemap, robots.txt, product structured data and social sharing previews.
- Image optimization, lazy loading, browser caching, CDN compatibility and Bengali Unicode support.
- Target mobile Core Web Vitals: **LCP ≤ 2.5 seconds, INP ≤ 200 ms, CLS ≤ 0.1**.

## 19. Project implementation phases

### Phase 1 — Core e-commerce launch
- Approved responsive storefront, Gawa Ghee catalogue, promotional landing page and direct-order checkout.
- COD, admin dashboard, order/inventory/customer management and basic reporting.
- Domain and hosting setup, Meta Pixel and analytics. Phase 1 must operate independently as a commercial website.

### Phase 2 — Business automation
- Online payments, courier APIs, automated SMS, Meta Conversions API, COD reconciliation, advanced reporting and multiple campaign management.

### Phase 3 — Business expansion
- Additional products/categories, customer accounts, loyalty/referrals, advanced segmentation, wholesale/distributor portal and mobile app integration.

## 20. Testing & acceptance criteria

- Exact approved branding and packaging; correct BDT 450 and 850 selling prices.
- Successful desktop/mobile orders, quantity/price/delivery calculations and admin receipt.
- Accurate inventory updates, cancellations and stock release.
- Customer/order records, invoice generation, order status changes and CSV exports.
- Accurate marketing events, protection against unauthorized admin access and backup restoration.
- Major-browser and in-app browser compatibility.
- Remove demonstration data, invented reviews, incorrect packaging and unapproved claims before launch.

## 21. Developer deliverables

- Fully functional responsive storefront and complete admin panel.
- Production database and campaign landing page management.
- All agreed API integrations, complete source code, database schema and technical documentation.
- Deployment/configuration documentation, admin manual and administrator training.
- Backup/recovery instructions and secure credential handover.
- Post-launch support and bug-fixing warranty.

All custom source code and project-specific assets must be handed over to Sattwik Foods. Disclose third-party licensing obligations.

## 22. Non-negotiable requirements

- Original approved logo and final Gawa Ghee packaging.
- Approved crimson-and-gold identity and desktop/mobile layout.
- Confirmed selling prices: BDT 450 and BDT 850.
- Bengali-first, mobile-first shopping; direct ordering without mandatory registration.
- Central order/inventory management and secure administration.
- Full ownership and access for Sattwik Foods.

## Attachments to provide

| Asset | Purpose |
|---|---|
| Original English and Bengali logos | Brand identity |
| Final 250g and 500g labels | Packaging accuracy |
| Approved Facebook promotional artwork | Product visuals and pricing |
| Approved desktop and mobile mockups | Responsive visual reference |
| Interactive website prototype | Functional reference |
| Existing website source package | Optional development starting point |

Attachments are to be supplied separately; they are not embedded in this document.

## Items remaining to be finalized

- Hosting provider and technology stack.
- Delivery charges inside/outside Dhaka and initial inventory.
- Official business emails, courier and payment providers.
- Legal policies and verified product quality claims.

Branding, packaging and confirmed prices are fixed requirements. Technical architecture, implementation phases and administrative features are proposed specifications for developer evaluation and quotation.

---

**SATTWIK FOODS**
স্বাদে ও ঘ্রাণে অতুলনীয়
www.sattwikfoods.com
