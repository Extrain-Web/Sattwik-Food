<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * An admin-built campaign / product landing page served at /{slug}
 * (e.g. /gawa-ghee): hero, pack cards, an on-page COD order form,
 * "why us" points, a picture gallery and FAQs.
 */
class LandingPage extends Model
{
    protected $fillable = [
        'name', 'slug', 'is_active', 'show_in_menu', 'sort_order',
        'kicker', 'headline', 'ribbon', 'points', 'hero_image',
        'product_ids', 'why_title', 'why_points', 'gallery_title', 'gallery',
        'show_faq', 'meta_title', 'meta_description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'show_in_menu' => 'boolean',
        'show_faq' => 'boolean',
        'sort_order' => 'integer',
        'product_ids' => 'array',
        'gallery' => 'array',
    ];

    /** Icons for the "why" cards, used in turn. */
    public const WHY_ICONS = ['fa-cow', 'fa-leaf', 'fa-shield-halved', 'fa-bowl-food', 'fa-star', 'fa-heart', 'fa-truck-fast', 'fa-award'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInMenu($query)
    {
        return $query->active()->where('show_in_menu', true)->orderBy('sort_order')->orderBy('id');
    }

    /** Non-empty lines of a textarea field. */
    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text)), 'strlen'));
    }

    public function pointList(): array
    {
        return self::lines($this->points);
    }

    public function whyList(): array
    {
        return self::lines($this->why_points);
    }

    /** Gallery entries that have a picture. */
    public function galleryItems(): array
    {
        return array_values(array_filter($this->gallery ?? [], fn ($g) => filled($g['image'] ?? null)));
    }

    /** URL of a stored picture: bundled site images (images/…) or the public disk. */
    public static function imageUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        return str_starts_with($path, 'images/') ? asset($path) : image_url($path);
    }

    /** The active packs chosen for this page, in the admin's order. */
    public function packs(): Collection
    {
        $ids = array_map('intval', $this->product_ids ?? []);

        $query = Product::with(['images', 'variants:id,product_id,stock,is_active', 'comboItems'])->active();
        if ($ids === []) {
            return $query->orderBy('price')->get();
        }

        return $query->whereIn('id', $ids)->get()
            ->sortBy(fn ($p) => array_search($p->id, $ids))
            ->values();
    }

    /** Slugs that would clash with the site's own pages. */
    public const RESERVED_SLUGS = [
        'admin', 'products', 'shop', 'cart', 'checkout', 'track', 'track-order', 'offers', 'categories', 'brands',
        'about', 'contact', 'faq', 'page', 'login', 'logout', 'register', 'forgot-password', 'reset-password',
        'user', 'wishlist', 'wholesale', 'reviews', 'api', 'storage', 'livewire', 'up', 'sitemap', 'robots',
        'images', 'build', 'verify-otp', 'account', 'dashboard',
    ];
}
