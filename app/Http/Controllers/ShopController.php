<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    /** Product flag filters: request value => model column. */
    private const FLAGS = [
        'best_seller' => 'is_best_seller',
        'featured' => 'is_featured',
        'new_arrival' => 'is_new_arrival',
    ];

    public function index(Request $request)
    {
        // Crafted URLs (search[]=x, categories[][]=x): keep only plain strings, so neither
        // the query below nor the view (which reads request() too) meets an unexpected array.
        foreach ($request->query->all() as $key => $value) {
            if (in_array($key, ['categories', 'brands', 'flags'], true)) {
                $request->query->set($key, array_values(array_filter((array) $value, 'is_string')));
            } elseif (! is_string($value)) {
                $request->query->remove($key);
            }
        }

        $topCategories = Category::active()->topLevel()->with(['children' => fn ($q) => $q->active()])->orderBy('sort_order')->get();
        $allBrands = Brand::active()->orderBy('sort_order')->orderBy('name')->get();

        // --- Selected filters (multi-select; legacy singular params still honoured) ---
        // Only plain strings count: crafted values like categories[][]=x are ignored.
        $strings = fn (string $key) => collect((array) $request->input($key, []))->filter(fn ($v) => is_string($v) && $v !== '');

        $selectedCategories = $strings('categories')->merge($strings('category'))->unique()->values();

        $selectedBrands = $strings('brands')->merge($strings('brand'))->unique()->values();

        $selectedFlags = $strings('flags')->intersect(array_keys(self::FLAGS))->values();

        // Expand category slugs to ids (a top-level category also covers its children)
        $categoryIds = $this->resolveCategoryIds($selectedCategories, $topCategories);
        $brandIds = $allBrands->whereIn('slug', $selectedBrands)->pluck('id');

        // Unknown / inactive slugs must not fall back to "everything": match nothing instead.
        $noMatch = ($selectedCategories->isNotEmpty() && $categoryIds->isEmpty())
            || ($selectedBrands->isNotEmpty() && $brandIds->isEmpty());

        // Single active category drives the page heading / breadcrumb
        $activeCategory = $selectedCategories->count() === 1
            ? Category::active()->where('slug', $selectedCategories->first())->first()
            : null;

        $searchTerm = is_string($request->input('search')) ? trim($request->input('search')) : '';
        $searchFilter = function ($q) use ($searchTerm) {
            $q->where(function ($sub) use ($searchTerm) {
                $sub->where('name', 'like', '%'.$searchTerm.'%')
                    ->orWhere('description', 'like', '%'.$searchTerm.'%')
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', '%'.$searchTerm.'%'))
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', '%'.$searchTerm.'%'));
            });
        };

        // --- Price bounds: derived from the category/brand/search context only ---
        $context = fn () => Product::active()
            ->when($noMatch, fn ($q) => $q->whereRaw('0 = 1'))
            ->when($categoryIds->isNotEmpty(), fn ($q) => $q->inCategories($categoryIds))
            ->when($brandIds->isNotEmpty(), fn ($q) => $q->whereIn('brand_id', $brandIds))
            ->when(filled($searchTerm), $searchFilter);

        $priceFloor = (int) floor($context()->min('price') ?? 0);
        $priceCeil = (int) ceil($context()->max('price') ?? 0);

        if ($priceCeil <= $priceFloor) {
            $priceCeil = $priceFloor + 100;
        }

        $minPrice = $request->filled('min_price') ? max($priceFloor, min($priceCeil, (int) $request->min_price)) : $priceFloor;
        $maxPrice = $request->filled('max_price') ? min($priceCeil, max($priceFloor, (int) $request->max_price)) : $priceCeil;

        if ($minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }

        // --- The product grid: every active filter applied ---
        $products = Product::with(['category', 'images', 'brand', 'variants:id,product_id,stock,is_active', 'comboItems'])
            ->active()
            ->when($noMatch, fn ($q) => $q->whereRaw('0 = 1'))
            ->when($categoryIds->isNotEmpty(), fn ($q) => $q->inCategories($categoryIds))
            ->when($brandIds->isNotEmpty(), fn ($q) => $q->whereIn('brand_id', $brandIds))
            ->when(filled($searchTerm), $searchFilter)
            ->when($request->filled('min_price'), fn ($q) => $q->where('price', '>=', $minPrice))
            ->when($request->filled('max_price'), fn ($q) => $q->where('price', '<=', $maxPrice))
            ->when($request->boolean('in_stock'), fn ($q) => $q->where('stock', '>', 0))
            ->when($request->boolean('out_of_stock'), fn ($q) => $q->where('stock', '<=', 0))
            ->when($request->boolean('on_sale'), fn ($q) => $q->whereRaw('(old_price - price) > 0'))
            ->when($request->boolean('combo'), fn ($q) => $q->where('is_combo', true))
            ->when($selectedFlags->isNotEmpty(), fn ($q) => $q->where(function ($sub) use ($selectedFlags) {
                foreach ($selectedFlags as $flag) {
                    $sub->orWhere(self::FLAGS[$flag], true);
                }
            }))
            ->when($request->sort === 'price_low', fn ($q) => $q->orderBy('price'))
            ->when($request->sort === 'price_high', fn ($q) => $q->orderByDesc('price'))
            ->when($request->sort === 'popular', fn ($q) => $q->orderByDesc('reviews_count'))
            ->when(! $request->filled('sort'), fn ($q) => $q->latest())
            ->paginate(15)
            ->withQueryString();

        // --- Per-option counts (global active products) for the filter labels ---
        // Distinct products per top category (main or extra category, incl. children).
        $categoryCounts = $topCategories->mapWithKeys(function ($category) {
            $ids = collect([$category->id])->merge($category->children->pluck('id'));

            return [$category->slug => (int) Product::active()->inCategories($ids)->count()];
        });

        $brands = $allBrands->map(function ($brand) {
            $brand->products_count = $brand->products()->where('is_active', true)->count();

            return $brand;
        });

        $flagCounts = [
            'best_seller' => (int) Product::active()->bestSeller()->count(),
            'featured' => (int) Product::active()->featured()->count(),
            'new_arrival' => (int) Product::active()->newArrival()->count(),
        ];

        $availabilityCounts = [
            'in_stock' => (int) Product::active()->where('stock', '>', 0)->count(),
            'out_of_stock' => (int) Product::active()->where('stock', '<=', 0)->count(),
            'on_sale' => (int) Product::active()->whereRaw('(old_price - price) > 0')->count(),
        ];

        return view('shop', [
            'categories' => $topCategories,
            'brands' => $brands,
            'products' => $products,
            'activeCategory' => $activeCategory,
            'priceFloor' => $priceFloor,
            'priceCeil' => $priceCeil,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'selectedCategories' => $selectedCategories,
            'selectedBrands' => $selectedBrands,
            'selectedFlags' => $selectedFlags,
            'categoryCounts' => $categoryCounts,
            'flagCounts' => $flagCounts,
            'availabilityCounts' => $availabilityCounts,
            'comboCount' => (int) Product::active()->combos()->count(),
        ]);
    }

    /** Turn selected category slugs into the full set of matching category ids. */
    private function resolveCategoryIds($slugs, $topCategories)
    {
        if ($slugs->isEmpty()) {
            return collect();
        }

        return Category::active()
            ->whereIn('slug', $slugs)
            ->get()
            ->flatMap(function ($category) {
                if ($category->parent_id) {
                    return [$category->id];
                }

                // Top-level: include the category itself and all of its children.
                return collect([$category->id])
                    ->merge(Category::where('parent_id', $category->id)->pluck('id'))
                    ->all();
            })
            ->unique()
            ->values();
    }
}
