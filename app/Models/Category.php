<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'image',
        'sort_order',
        'is_active',
        'show_on_home',
        'home_layout',
        'home_max_products',
        'home_per_page',
        'home_order',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_on_home' => 'boolean',
            'home_max_products' => 'integer',
            'home_per_page' => 'integer',
            'home_order' => 'integer',
        ];
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /** "Men's › Jackets" for subcategories, just the name for top-level ones. */
    public function getFullNameAttribute(): string
    {
        return $this->parent_id && $this->parent ? $this->parent->name.' › '.$this->name : (string) $this->name;
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function scopeTopLevel($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Every category as a flat, depth-first list (parent, then its children,
     * grandchildren …). Each item gets a non-persisted `depth` (0 = top level).
     * Categories whose parent chain is broken (missing parent or a loop) are
     * appended at the end so they always stay visible and editable.
     */
    public static function flatTree(): \Illuminate\Database\Eloquent\Collection
    {
        $all = static::orderBy('sort_order')->orderBy('name')->get();
        $byParent = $all->groupBy(fn ($c) => (int) $c->parent_id);
        $out = new \Illuminate\Database\Eloquent\Collection();
        $seen = [];

        $walk = function (int $parentId, int $depth) use (&$walk, &$seen, $byParent, $out) {
            foreach ($byParent->get($parentId, []) as $category) {
                if (isset($seen[$category->id])) {
                    continue;
                }
                $seen[$category->id] = true;
                $category->depth = $depth;
                $out->push($category);
                $walk($category->id, $depth + 1);
            }
        };

        $walk(0, 0);

        foreach ($all as $category) {
            if (! isset($seen[$category->id])) {
                $seen[$category->id] = true;
                $category->depth = 0;
                $out->push($category);
                $walk($category->id, 1);
            }
        }

        return $out;
    }

    /** IDs of all children, grandchildren … of this category. */
    public function descendantIds(): array
    {
        $ids = [];
        $frontier = [$this->id];

        while ($frontier) {
            $frontier = static::whereIn('parent_id', $frontier)
                ->whereNotIn('id', [...$ids, $this->id])
                ->pluck('id')
                ->all();
            $ids = [...$ids, ...$frontier];
        }

        return $ids;
    }

    /** Distinct products in this category or any descendant (main or extra category). */
    public function productCountWithDescendants(): int
    {
        return Product::inCategories([$this->id, ...$this->descendantIds()])->count();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    protected static function booted(): void
    {
        static::saved(fn () => \App\Http\Controllers\SitemapController::clearCache());
        static::deleted(fn () => \App\Http\Controllers\SitemapController::clearCache());
    }
}
