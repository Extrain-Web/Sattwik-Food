<?php

namespace App\Providers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Page;
use App\Models\Testimonial;
use App\Observers\CacheBuster;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use App\Services\Cart;
use App\Services\Wishlist;
use App\Support\MailConfig;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.tailwind');

        // Fresh upload with the placeholder APP_URL still in .env: use the real domain of the request.
        if (! $this->app->runningInConsole() && str_contains((string) config('app.url'), 'your-domain.com')) {
            config(['app.url' => request()->getSchemeAndHttpHost()]);
        }

        // Which proxies may set X-Forwarded-For (client IP used by rate limits and logs).
        // TRUSTED_PROXIES: "*" = any (behind Cloudflare/CDN), "" = none (direct hosting), or a comma list of IPs/CIDRs.
        $proxies = trim((string) config('app.trusted_proxies', '*'));
        \Illuminate\Http\Middleware\TrustProxies::at(
            $proxies === '*' ? '*' : array_values(array_filter(array_map('trim', explode(',', $proxies))))
        );

        // Mail credentials saved in the admin panel win over .env (wrapped so a
        // missing settings table during migrate/install can't break booting).
        try {
            MailConfig::apply();
        } catch (\Throwable $e) {
            // no settings table yet — ignore
        }

        // Admin edits to these instantly invalidate the cached home/nav fragments.
        foreach ([Banner::class, Category::class, Testimonial::class] as $model) {
            $model::observe(CacheBuster::class);
        }

        // Fraud Checker: flag new orders from phones with returned parcels / on the blocked list.
        \App\Models\Order::observe(\App\Observers\OrderFraudObserver::class);

        // The header/drawer category tree is identical for every visitor on every
        // page, so it is cached and busted by the CacheBuster observer on save.
        View::composer(['partials.header', 'partials.sattwik-header', 'partials.category-drawer', 'partials.mobile-menu-drawer'], function ($view) {
            $navCategories = Cache::remember('nav:categories', now()->addHours(6), fn () => Category::active()->topLevel()
                ->withCount('products')
                ->with(['children' => fn ($query) => $query->active()->orderBy('sort_order')])
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Category $category) => [
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'image' => $category->image,
                    'products_count' => $category->products_count,
                    'subcategories' => $category->children->map(fn (Category $child) => [
                        'name' => $child->name,
                        'slug' => $child->slug,
                    ])->all(),
                ])->all());

            $view->with('navCategories', $navCategories);
            $view->with('cartCount', app(Cart::class)->count());
            $view->with('wishlistCount', app(Wishlist::class)->count());
        });

        View::composer(['partials.footer', 'partials.sattwik-footer'], function ($view) {
            $view->with('siteSettings', SiteSetting::getAll());
            $view->with('socialLinks', SocialLink::visible()->get());
            $view->with('footerPages', Page::visible()->get());
        });

        View::composer('partials.quick-contact', function ($view) {
            $view->with('siteSettings', SiteSetting::getAll());
        });

        View::composer(['partials.header', 'partials.mobile-nav', 'livewire.global-search'], function ($view) {
            $searchCategories = Cache::remember('nav:search_categories', now()->addHours(6), function () {
                return Category::active()->orderBy('sort_order')->pluck('name')->values()->all();
            });
            $view->with('searchCategories', $searchCategories);
        });

        View::composer('partials.mobile-nav', function ($view) {
            $view->with('cartCount', app(Cart::class)->count());
        });

        View::composer(['components.product-card', 'product-details'], function ($view) {
            $view->with('wishlistIds', app(Wishlist::class)->raw());
        });
    }
}
