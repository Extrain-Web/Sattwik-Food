<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'logo',
        'sort_order',
        'is_active',
        'show_on_home',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_on_home' => 'boolean',
        ];
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOnHome($query)
    {
        return $query->where('show_on_home', true);
    }

    protected static function booted(): void
    {
        // Also drop the cached homepage "Shop by Brand" row.
        static::saved(function () {
            \App\Http\Controllers\SitemapController::clearCache();
            \Illuminate\Support\Facades\Cache::forget('home:brands');
        });
        static::deleted(function () {
            \App\Http\Controllers\SitemapController::clearCache();
            \Illuminate\Support\Facades\Cache::forget('home:brands');
        });
    }
}
