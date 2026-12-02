<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WholesaleProduct extends Model
{
    use WholesaleSearchable;

    public const SALES_UNITS = ['EA', 'PCS', 'BOX', 'PACK', 'SET', 'BOTTLE', 'TUBE'];

    protected $fillable = [
        'wholesale_section_id', 'name', 'slug', 'brand', 'sku', 'size', 'sales_unit', 'case_qty',
        'min_cases', 'price', 'description', 'image', 'in_stock', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'case_qty' => 'integer',
            'min_cases' => 'integer',
            'in_stock' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $p) {
            if (blank($p->slug)) {
                $p->slug = static::uniqueSlug($p->name, $p->id);
            }
        });

        // Remove the picture files together with the product.
        static::deleting(function (self $p) {
            $files = $p->images()->pluck('image')->push($p->image)->filter()->all();
            if ($files) {
                Storage::disk('public')->delete($files);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function section()
    {
        return $this->belongsTo(WholesaleSection::class, 'wholesale_section_id');
    }

    public function images()
    {
        return $this->hasMany(WholesaleProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    /** Active and not inside a hidden section: what the public catalog and the cart may use. */
    public function scopeVisible($q)
    {
        return $q->active()->where(fn ($w) => $w->whereNull('wholesale_section_id')
            ->orWhereHas('section', fn ($s) => $s->where('is_active', true)));
    }

    public function scopeOrdered($q)
    {
        return $q->orderBy('sort_order')->orderByDesc('id');
    }

    /** All pictures: the main image first, then the gallery. */
    public function getGalleryAttribute(): array
    {
        return collect([$this->image])->merge($this->images->pluck('image'))->filter()->unique()->values()->all();
    }

    /** Price of one full case. */
    public function getCasePriceAttribute(): float
    {
        return round((float) $this->price * max(1, (int) $this->case_qty), 2);
    }
}
