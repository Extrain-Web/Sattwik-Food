<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class GlobalSearch extends Component
{
    public $query = '';

    /** Optional category slug the search is limited to ("" = all). */
    public $category = '';

    public function setCategory(string $slug = ''): void
    {
        $this->category = $slug;
    }

    public function render()
    {
        $results = collect();
        $matchedCategories = collect();
        $totalCount = 0;

        $searchTerm = trim($this->query);
        $scopeIds = collect();
        if ($this->category !== '') {
            $scope = Category::active()->where('slug', $this->category)->with('children:id,parent_id')->first();
            $scopeIds = $scope ? collect([$scope->id])->merge($scope->children->pluck('id')) : collect();
        }

        if (strlen($searchTerm) >= 2) {
            // Search matching categories
            $matchedCategories = Category::active()
                ->where('name', 'like', '%' . $searchTerm . '%')
                ->with('parent:id,name')
                ->withCount('products')
                ->take(4)
                ->get();

            // Search products by name OR category OR brand
            $baseQuery = Product::active()
                ->with(['category:id,name,slug,parent_id', 'category.parent:id,name', 'images'])
                ->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'like', '%' . $searchTerm . '%')
                        ->orWhereHas('category', fn ($c) => $c->where('name', 'like', '%' . $searchTerm . '%'))
                        ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', '%' . $searchTerm . '%'));
                })
                ->when($scopeIds->isNotEmpty(), fn ($q) => $q->inCategories($scopeIds));

            $totalCount = $baseQuery->count();
            $results = $baseQuery->take(6)->get();
        }

        $allCategories = Cache::remember('nav:search_categories', now()->addHours(6), function () {
            return Category::active()->orderBy('sort_order')->pluck('name')->values()->all();
        });

        $filterCategories = Cache::remember('nav:search_filter_categories', now()->addHours(6), function () {
            return Category::active()->topLevel()->orderBy('sort_order')->get(['name', 'slug'])->toArray();
        });

        return view('livewire.global-search', [
            'filterCategories' => $filterCategories,
            'results' => $results,
            'matchedCategories' => $matchedCategories,
            'totalCount' => $totalCount,
            'allCategories' => $allCategories,
        ]);
    }
}
