<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    /**
     * Sattwik Foods home: hero banner(s), the pack list, why-us, uses.
     */
    public function index()
    {
        // Banners change rarely — cached; the admin panel busts the cache on save
        // (CacheBuster observer). Same cache entry shape as before: [hero, promo, mid].
        $homeBanners = Cache::remember('home:banners', now()->addHours(6), function () {
            $banners = Banner::active()->whereIn('type', ['hero', 'promo', 'mid'])->orderBy('sort_order')->get();

            return [
                $banners->where('type', 'hero')->values(),
                $banners->where('type', 'promo')->values(),
                $banners->where('type', 'mid')->values(),
            ];
        });
        $heroBanners = $homeBanners[0];

        // "পছন্দের প্যাক বেছে নিন": every active product, smallest pack first.
        $products = Product::with(['images', 'variants:id,product_id,stock,is_active'])
            ->active()
            ->where('is_combo', false) // combo offers live under Products → কম্বো অফার
            ->orderByDesc('is_featured')
            ->orderBy('price')
            ->orderBy('id')
            ->take(12)
            ->get();

        return view('home', compact('heroBanners', 'products'));
    }
}
