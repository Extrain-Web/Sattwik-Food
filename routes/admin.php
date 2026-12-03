<?php

use App\Http\Controllers\Admin\AboutPageController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\ContactPageController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\ProductReviewController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\DeliveryChargeController;
use App\Http\Controllers\Admin\QuickContactController;
use App\Http\Controllers\Admin\SmtpSettingController;
use App\Http\Controllers\Admin\TelegramSettingController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PromoBannerController;
use App\Http\Controllers\Admin\CustomScriptController;
use App\Http\Controllers\Admin\LogViewerController;
use App\Http\Controllers\Admin\PixelSettingController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\SocialLinkController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\TopSellingController;
use App\Http\Controllers\Admin\WholesaleRequestController;
use App\Http\Middleware\EnsureUserIsSuperAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {

    // 'admin' = any staff account; RestrictStaffRoutes keeps Staff to orders & support.
    Route::middleware(['admin', \App\Http\Middleware\RestrictStaffRoutes::class])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('categories', CategoryController::class)->except('show');
        Route::patch('categories/{category}/toggle-home', [CategoryController::class, 'toggleHome'])->name('categories.toggle-home');

        // Homepage Category Sections (Ariomart Style)
        Route::get('homepage/category-sections', [\App\Http\Controllers\Admin\CategorySectionController::class, 'index'])->name('homepage.category-sections.index');
        Route::patch('homepage/category-sections/{category}/toggle', [\App\Http\Controllers\Admin\CategorySectionController::class, 'toggle'])->name('homepage.category-sections.toggle');
        Route::post('homepage/category-sections/reorder', [\App\Http\Controllers\Admin\CategorySectionController::class, 'reorder'])->name('homepage.category-sections.reorder');
        Route::put('homepage/category-sections/{category}/settings', [\App\Http\Controllers\Admin\CategorySectionController::class, 'updateSettings'])->name('homepage.category-sections.settings');

        Route::resource('brands', BrandController::class)->except('show');
        Route::resource('banners', BannerController::class)->except('show');
        Route::resource('promo-banners', PromoBannerController::class)->except('show')->parameters(['promo-banners' => 'banner']);
        Route::get('products/export', [ProductController::class, 'export'])->name('products.export');
        Route::get('products/check-sku', [ProductController::class, 'checkSku'])->name('products.check-sku');
        Route::get('products/check-slug', [ProductController::class, 'checkSlug'])->name('products.check-slug');
        Route::resource('products', ProductController::class);
        Route::delete('products/{product}/images/{image}', [ProductController::class, 'destroyImage'])->name('products.images.destroy');

        Route::get('top-selling', [TopSellingController::class, 'edit'])->name('top-selling.edit');
        Route::put('top-selling', [TopSellingController::class, 'update'])->name('top-selling.update');
        Route::resource('testimonials', TestimonialController::class)->except('show');
        Route::patch('testimonials/{testimonial}/accept', [TestimonialController::class, 'accept'])->name('testimonials.accept');
        Route::patch('testimonials/{testimonial}/reject', [TestimonialController::class, 'reject'])->name('testimonials.reject');

        // Incomplete orders (abandoned checkouts)
        Route::get('incomplete-orders', [\App\Http\Controllers\Admin\AbandonedCheckoutController::class, 'index'])->name('abandoned-checkouts.index');
        Route::patch('incomplete-orders/{abandonedCheckout}', [\App\Http\Controllers\Admin\AbandonedCheckoutController::class, 'update'])->name('abandoned-checkouts.update');
        Route::get('incomplete-orders/{abandonedCheckout}/convert', [\App\Http\Controllers\Admin\AbandonedCheckoutController::class, 'convert'])->name('abandoned-checkouts.convert');
        Route::delete('incomplete-orders/{abandonedCheckout}', [\App\Http\Controllers\Admin\AbandonedCheckoutController::class, 'destroy'])->name('abandoned-checkouts.destroy');

        Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/export', [CustomerController::class, 'export'])->name('customers.export');
        Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::put('customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');

        Route::get('product-reviews', [ProductReviewController::class, 'index'])->name('product-reviews.index');
        Route::patch('product-reviews/{review}/approve', [ProductReviewController::class, 'approve'])->name('product-reviews.approve');
        Route::patch('product-reviews/{review}/reject', [ProductReviewController::class, 'reject'])->name('product-reviews.reject');
        Route::delete('product-reviews/{review}', [ProductReviewController::class, 'destroy'])->name('product-reviews.destroy');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');

        Route::resource('coupons', CouponController::class)->except('show');
        Route::resource('faqs', \App\Http\Controllers\Admin\FaqController::class)->except('show');
        Route::resource('combos', \App\Http\Controllers\Admin\ComboController::class)->except('show')->parameters(['combos' => 'combo']);
        Route::resource('landing-pages', \App\Http\Controllers\Admin\LandingPageController::class)->except('show')->parameters(['landing-pages' => 'landingPage']);
        Route::post('landing-pages/{landingPage}/duplicate', [\App\Http\Controllers\Admin\LandingPageController::class, 'duplicate'])->name('landing-pages.duplicate');
        Route::patch('landing-pages/{landingPage}/toggle', [\App\Http\Controllers\Admin\LandingPageController::class, 'toggle'])->name('landing-pages.toggle');

        Route::get('delivery-charge', [DeliveryChargeController::class, 'edit'])->name('delivery.edit');
        Route::put('delivery-charge', [DeliveryChargeController::class, 'update'])->name('delivery.update');

        Route::resource('pages', PageController::class)->except('show');

        Route::get('social-links', [SocialLinkController::class, 'edit'])->name('social-links.edit');
        Route::put('social-links', [SocialLinkController::class, 'update'])->name('social-links.update');

        Route::get('about-page', [AboutPageController::class, 'edit'])->name('about.edit');
        Route::put('about-page', [AboutPageController::class, 'update'])->name('about.update');

        Route::get('contact-page', [ContactPageController::class, 'edit'])->name('contact-page.edit');
        Route::put('contact-page', [ContactPageController::class, 'update'])->name('contact-page.update');

        Route::get('messages', [ContactMessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [ContactMessageController::class, 'show'])->name('messages.show');
        Route::delete('messages/{message}', [ContactMessageController::class, 'destroy'])->name('messages.destroy');

        Route::get('wholesale', [WholesaleRequestController::class, 'index'])->name('wholesale.index');
        Route::get('wholesale/{wholesale}', [WholesaleRequestController::class, 'show'])->name('wholesale.show');
        Route::get('wholesale/{wholesale}/license', [WholesaleRequestController::class, 'license'])->name('wholesale.license');
        Route::patch('wholesale/{wholesale}/status', [WholesaleRequestController::class, 'updateStatus'])->name('wholesale.status');
        Route::delete('wholesale/{wholesale}', [WholesaleRequestController::class, 'destroy'])->name('wholesale.destroy');

        // Wholesale catalog (separate from retail products)
        Route::get('wholesale-sections', [\App\Http\Controllers\Admin\WholesaleSectionController::class, 'index'])->name('wholesale-sections.index');
        Route::post('wholesale-sections', [\App\Http\Controllers\Admin\WholesaleSectionController::class, 'store'])->name('wholesale-sections.store');
        Route::put('wholesale-sections/{section}', [\App\Http\Controllers\Admin\WholesaleSectionController::class, 'update'])->name('wholesale-sections.update');
        Route::delete('wholesale-sections/{section}', [\App\Http\Controllers\Admin\WholesaleSectionController::class, 'destroy'])->name('wholesale-sections.destroy');

        Route::get('wholesale-products', [\App\Http\Controllers\Admin\WholesaleProductController::class, 'index'])->name('wholesale-products.index');
        Route::get('wholesale-products/create', [\App\Http\Controllers\Admin\WholesaleProductController::class, 'create'])->name('wholesale-products.create');
        Route::post('wholesale-products', [\App\Http\Controllers\Admin\WholesaleProductController::class, 'store'])->name('wholesale-products.store');
        Route::get('wholesale-products/{product}/edit', [\App\Http\Controllers\Admin\WholesaleProductController::class, 'edit'])->name('wholesale-products.edit');
        Route::put('wholesale-products/{product}', [\App\Http\Controllers\Admin\WholesaleProductController::class, 'update'])->name('wholesale-products.update');
        Route::delete('wholesale-products/{product}', [\App\Http\Controllers\Admin\WholesaleProductController::class, 'destroy'])->name('wholesale-products.destroy');
        Route::delete('wholesale-products/{product}/images/{image}', [\App\Http\Controllers\Admin\WholesaleProductController::class, 'destroyImage'])->name('wholesale-products.images.destroy');

        Route::get('wholesale-orders', [\App\Http\Controllers\Admin\WholesaleOrderController::class, 'index'])->name('wholesale-orders.index');
        Route::get('wholesale-orders/{order}', [\App\Http\Controllers\Admin\WholesaleOrderController::class, 'show'])->name('wholesale-orders.show');
        Route::patch('wholesale-orders/{order}', [\App\Http\Controllers\Admin\WholesaleOrderController::class, 'update'])->name('wholesale-orders.update');
        Route::delete('wholesale-orders/{order}', [\App\Http\Controllers\Admin\WholesaleOrderController::class, 'destroy'])->name('wholesale-orders.destroy');

        Route::get('quick-contact', [QuickContactController::class, 'edit'])->name('quick-contact.edit');
        Route::put('quick-contact', [QuickContactController::class, 'update'])->name('quick-contact.update');

        // Courier (Steadfast): ready to book / on the way / delivered / returned
        Route::get('courier', [\App\Http\Controllers\Admin\CourierController::class, 'index'])->name('courier.index');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/export', [OrderController::class, 'export'])->name('orders.export');
        Route::get('orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::delete('orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::patch('orders/{order}/payment', [OrderController::class, 'updatePayment'])->name('orders.payment');
        Route::patch('orders/{order}/payment/verify', [OrderController::class, 'verifyManualPayment'])->name('orders.payment.verify');
        Route::patch('orders/{order}/tracking', [OrderController::class, 'updateTracking'])->name('orders.tracking');
        Route::get('steadfast/track', [\App\Http\Controllers\Admin\SteadfastController::class, 'track'])->name('steadfast.track');
        Route::post('orders/{order}/steadfast/book', [\App\Http\Controllers\Admin\SteadfastController::class, 'bookOrder'])->name('orders.steadfast.book');
        Route::get('orders/{order}/steadfast/status', [\App\Http\Controllers\Admin\SteadfastController::class, 'orderStatus'])->name('orders.steadfast.status');
        Route::get('orders/{order}/steadfast/customer-record', [\App\Http\Controllers\Admin\SteadfastController::class, 'customerRecord'])->name('orders.steadfast.customerRecord');

        // Fraud Checker (orders from phones with returned parcels / blocked numbers) — staff + super admins.
        Route::get('fraud-checker', [\App\Http\Controllers\Admin\FraudCheckerController::class, 'index'])->name('fraud.index');
        Route::get('fraud-checker/steadfast-record', [\App\Http\Controllers\Admin\SteadfastController::class, 'phoneRecord'])->name('fraud.steadfast');
        Route::patch('fraud-checker/orders/{order}/approve', [\App\Http\Controllers\Admin\FraudCheckerController::class, 'approve'])->name('fraud.approve');
        Route::patch('fraud-checker/orders/{order}/reject', [\App\Http\Controllers\Admin\FraudCheckerController::class, 'reject'])->name('fraud.reject');
        Route::post('fraud-checker/blocked', [\App\Http\Controllers\Admin\FraudCheckerController::class, 'block'])->name('fraud.block');
        Route::delete('fraud-checker/blocked/{blockedPhone}', [\App\Http\Controllers\Admin\FraudCheckerController::class, 'unblock'])->name('fraud.unblock');

        // Site-wide settings, integrations, logs and staff management: super admins only.
        // Regular staff keep orders, products, customers, coupons, reports and content.
        Route::middleware(EnsureUserIsSuperAdmin::class)->group(function () {
            Route::get('settings', [SiteSettingController::class, 'index'])->name('settings.index');
            Route::get('settings/general', [SiteSettingController::class, 'edit'])->name('settings.general');
            Route::put('settings/general', [SiteSettingController::class, 'update'])->name('settings.update');
            Route::get('settings/edit', fn() => redirect()->route('admin.settings.general'))->name('settings.edit');

            // Laravel Logs (Settings Submenu)
            Route::get('logs', [LogViewerController::class, 'index'])->name('logs.index');
            Route::put('logs', [LogViewerController::class, 'update'])->name('logs.update');
            Route::post('logs/clear', [LogViewerController::class, 'clear'])->name('logs.clear');
            Route::get('logs/download', [LogViewerController::class, 'download'])->name('logs.download');
            Route::post('logs/test-entry', [LogViewerController::class, 'testEntry'])->name('logs.test-entry');

            // Pixel & Tracking Settings
            Route::get('pixel', [PixelSettingController::class, 'edit'])->name('pixel.edit');
            Route::put('pixel', [PixelSettingController::class, 'update'])->name('pixel.update');
            Route::post('pixel/test-capi', [PixelSettingController::class, 'testCapi'])->name('pixel.test-capi');

            // Site Scripts & Tracking (Header & Body code injection)
            Route::get('scripts', [CustomScriptController::class, 'edit'])->name('scripts.edit');
            Route::put('scripts', [CustomScriptController::class, 'update'])->name('scripts.update');

            Route::get('staff', [\App\Http\Controllers\Admin\StaffController::class, 'index'])->name('staff.index');
            Route::post('staff', [\App\Http\Controllers\Admin\StaffController::class, 'store'])->name('staff.store');
            Route::delete('staff/{staff}', [\App\Http\Controllers\Admin\StaffController::class, 'destroy'])->name('staff.destroy');

            Route::get('telegram', [TelegramSettingController::class, 'edit'])->name('telegram.edit');
            Route::put('telegram', [TelegramSettingController::class, 'update'])->name('telegram.update');
            Route::post('telegram/test', [TelegramSettingController::class, 'test'])->name('telegram.test');

            Route::get('smtp', [SmtpSettingController::class, 'edit'])->name('smtp.edit');
            Route::put('smtp', [SmtpSettingController::class, 'update'])->name('smtp.update');
            Route::post('smtp/test', [SmtpSettingController::class, 'test'])->name('smtp.test');

            // Payment Methods (COD, bKash / Nagad / Rocket, PipraPay)
            Route::get('settings/payment-methods', [\App\Http\Controllers\Admin\PaymentMethodController::class, 'edit'])->name('payment-methods.edit');
            Route::put('settings/payment-methods', [\App\Http\Controllers\Admin\PaymentMethodController::class, 'update'])->name('payment-methods.update');

            Route::get('steadfast', [\App\Http\Controllers\Admin\SteadfastController::class, 'index'])->name('steadfast.index');
            Route::put('steadfast', [\App\Http\Controllers\Admin\SteadfastController::class, 'update'])->name('steadfast.update');
            Route::post('steadfast/ping', [\App\Http\Controllers\Admin\SteadfastController::class, 'ping'])->name('steadfast.ping');
            Route::post('steadfast/balance', [\App\Http\Controllers\Admin\SteadfastController::class, 'getBalance'])->name('steadfast.balance');
        });
    });
});
