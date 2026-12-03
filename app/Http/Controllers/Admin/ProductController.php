<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\ImageOptimizer;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /** Stock level below which a product counts as "low". */
    public const LOW_STOCK = 10;

    public function index(Request $request)
    {
        $this->dropArrayQueryParams($request);

        $perPage = min(100, max(10, (int) $request->input('per_page', 20)));
        $products = $this->filteredQuery($request)->paginate($perPage)->withQueryString();

        // Counters shown as quick filter chips.
        $counts = [
            'all' => Product::where('is_combo', false)->count(),
            'low' => Product::where('is_combo', false)->whereBetween('stock', [1, self::LOW_STOCK])->count(),
            'out' => Product::where('is_combo', false)->where('stock', '<=', 0)->count(),
            'inactive' => Product::where('is_combo', false)->where('is_active', false)->count(),
        ];

        return view('admin.products.index', [
            'products' => $products,
            'counts' => $counts,
            'lowStock' => self::LOW_STOCK,
            'categoryGroups' => $this->categoryGroups(),
            'brands' => $this->brands(),
        ]);
    }

    /** One-click CSV export of the current filtered result set. */
    public function export(Request $request)
    {
        $this->dropArrayQueryParams($request);

        $products = $this->filteredQuery($request)->get();

        $rows = $products->map(fn (Product $p) => [
            $p->id,
            $p->sku,
            $p->name,
            $p->category?->name,
            $p->brand?->name,
            $p->price,
            $p->old_price,
            $p->stock,
            $p->is_active ? 'Active' : 'Inactive',
            $p->is_featured ? 'Yes' : 'No',
            $p->is_best_seller ? 'Yes' : 'No',
            $p->is_new_arrival ? 'Yes' : 'No',
            $p->created_at?->format('Y-m-d H:i'),
        ]);

        return Csv::download(
            'products-'.now()->format('Y-m-d'),
            ['ID', 'SKU', 'Name', 'Category', 'Brand', 'Price', 'Old Price', 'Stock', 'Status', 'Featured', 'Best Seller', 'New Arrival', 'Created'],
            $rows,
        );
    }

    /** The product list query with every filter and sort of the list page (shared by index and export). */
    private function filteredQuery(Request $request)
    {
        $query = Product::with(['category', 'brand'])->where('is_combo', false) // combos: Admin → Combo Offers
            ->when($request->search, fn ($q, $search) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%");
            }))
            ->when($request->category, fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->brand, fn ($q, $id) => $q->where('brand_id', $id))
            ->when($request->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->stock === 'low', fn ($q) => $q->whereBetween('stock', [1, self::LOW_STOCK]))
            ->when($request->stock === 'out', fn ($q) => $q->where('stock', '<=', 0))
            ->when($request->stock === 'in', fn ($q) => $q->where('stock', '>', self::LOW_STOCK))
            ->when($request->flag === 'featured', fn ($q) => $q->where('is_featured', true))
            ->when($request->flag === 'best_seller', fn ($q) => $q->where('is_best_seller', true))
            ->when($request->flag === 'new_arrival', fn ($q) => $q->where('is_new_arrival', true))
            ->when($request->filled('min_price'), fn ($q) => $q->where('price', '>=', (float) $request->min_price))
            ->when($request->filled('max_price'), fn ($q) => $q->where('price', '<=', (float) $request->max_price));

        return match ($request->sort) {
            'name' => $query->orderBy('name'),
            'price_low' => $query->orderBy('price'),
            'price_high' => $query->orderByDesc('price'),
            'stock_low' => $query->orderBy('stock'),
            'stock_high' => $query->orderByDesc('stock'),
            'oldest' => $query->oldest(),
            default => $query->latest(),
        };
    }

    /** Crafted array values (?search[]=x) are ignored instead of crashing the string filters. */
    private function dropArrayQueryParams(Request $request): void
    {
        $request->query->replace(array_filter($request->query->all(), fn ($value) => ! is_array($value)));
    }

    public function create()
    {
        $categoryGroups = $this->categoryGroups();
        $brands = $this->brands();

        return view('admin.products.create', compact('categoryGroups', 'brands'));
    }

    public function checkSku(Request $request)
    {
        $sku = $request->query('sku');
        $ignoreId = $request->query('ignore_id');

        if (! is_string($sku) || trim($sku) === '') {
            return response()->json(['valid' => true]);
        }

        $taken = $this->skuTaken($sku, is_numeric($ignoreId) ? (int) $ignoreId : null);

        return response()->json([
            'valid' => ! $taken,
            'message' => $taken ? 'This SKU is already taken' : 'SKU is available'
        ]);
    }

    /** SKU already used by another product or by another product's variant (case-insensitive). */
    private function skuTaken(string $sku, ?int $ignoreProductId = null): bool
    {
        $sku = mb_strtolower(trim($sku));

        return Product::whereRaw('lower(sku) = ?', [$sku])
                ->when($ignoreProductId, fn ($q) => $q->where('id', '!=', $ignoreProductId))
                ->exists()
            || ProductVariant::whereRaw('lower(sku) = ?', [$sku])
                ->when($ignoreProductId, fn ($q) => $q->where('product_id', '!=', $ignoreProductId))
                ->exists();
    }

    public function checkSlug(Request $request)
    {
        $raw = $request->query('slug');
        $ignoreId = $request->query('ignore_id');

        if (! is_string($raw) || trim($raw) === '') {
            return response()->json([
                'valid' => null,
                'slug' => '',
                'message' => '',
            ]);
        }

        $slug = Str::slug($raw);

        if (!$slug) {
            return response()->json([
                'valid' => false,
                'slug' => '',
                'message' => 'Please enter a valid slug containing letters, numbers, or dashes.',
            ]);
        }

        $query = Product::where('slug', $slug);
        if (is_numeric($ignoreId)) {
            $query->where('id', '!=', $ignoreId);
        }

        $isTaken = $query->exists();

        return response()->json([
            'valid' => !$isTaken,
            'slug' => $slug,
            'message' => $isTaken ? 'This slug is already in use by another product.' : 'Slug is available!',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        // validated() has already normalised a typed slug; otherwise generate one.
        $data['slug'] ??= $this->uniqueSlug((Str::slug($data['name']) ?: 'product').'-'.Str::lower(Str::random(4)));

        if ($request->hasFile('main_image')) {
            $data['main_image'] = app(ImageOptimizer::class)->store($request->file('main_image'), 'products');
        }

        $data['attributes'] = [
            'show_variant_image' => $request->boolean('show_variant_image'),
        ];

        $product = Product::create($data);

        $this->storeVariants($request, $product);
        $this->storeImages($request, $product);
        $this->syncExtraCategories($request, $product);

        return redirect()->route('admin.products.index')->with('status', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        return redirect()->route('admin.products.edit', $product);
    }

    public function edit(Product $product)
    {
        $categoryGroups = $this->categoryGroups();
        $brands = $this->brands();
        $product->load(['images', 'variants', 'extraCategories']);

        return view('admin.products.edit', compact('product', 'categoryGroups', 'brands'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);

        // An emptied slug field keeps the current slug.
        if (empty($data['slug'])) {
            unset($data['slug']);
        }

        if ($request->hasFile('main_image')) {
            // Raw column only: the main_image accessor falls back to the first gallery image.
            app(ImageOptimizer::class)->delete($product->getRawOriginal('main_image'));
            $data['main_image'] = app(ImageOptimizer::class)->store($request->file('main_image'), 'products');
        }

        $attrs = $product->attributes ?? [];
        if (!is_array($attrs)) {
            $attrs = [];
        }
        $attrs['show_variant_image'] = $request->boolean('show_variant_image');
        $data['attributes'] = $attrs;

        $product->update($data);

        $this->storeVariants($request, $product);
        $this->storeImages($request, $product);
        $this->syncExtraCategories($request, $product);

        return redirect()->route('admin.products.index')->with('status', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $optimizer = app(ImageOptimizer::class);

        $optimizer->delete($product->getRawOriginal('main_image'));

        foreach ($product->images as $image) {
            $optimizer->delete($image->image);
        }

        foreach ($product->variants as $variant) {
            $optimizer->delete(...array_values((array) ($variant->images ?? [])));
        }

        // Reviews are removed by the FK cascade, their photos are not.
        $optimizer->delete(...$product->reviews()->whereNotNull('profile_image')->pluck('profile_image')->all());

        $product->delete();

        return redirect()->route('admin.products.index')->with('status', 'Product deleted successfully.');
    }

    public function destroyImage(Request $request, Product $product, ProductImage $image)
    {
        abort_if($image->product_id !== $product->id, 404);

        app(ImageOptimizer::class)->delete($image->image);

        $image->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Image removed.']);
        }

        return back()->with('status', 'Image removed.');
    }

    /** All categories, depth-first with a `depth` attribute, for nested selects. */
    private function categoryGroups()
    {
        return Category::flatTree();
    }

    private function brands()
    {
        return Brand::orderBy('name')->get();
    }

    /** Make a product slug unique by appending -2, -3 … */
    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = $base;
        $i = 2;

        while (Product::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /** Extra categories (category_product pivot), never including the main category. */
    private function syncExtraCategories(Request $request, Product $product): void
    {
        $ids = collect($request->input('extra_categories', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->reject(fn ($id) => $id === (int) $product->category_id)
            ->unique()
            ->values()
            ->all();

        $product->extraCategories()->sync($ids);
    }

    private function storeImages(Request $request, Product $product): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $startOrder = $product->images()->max('sort_order') + 1;

        foreach ($request->file('images') as $index => $file) {
            $product->images()->create([
                'image' => app(ImageOptimizer::class)->store($file, 'products'),
                'sort_order' => $startOrder + $index,
            ]);
        }
    }

    private function storeVariants(Request $request, Product $product): void
    {
        $optimizer = app(ImageOptimizer::class);

        if (! $request->boolean('has_variants') || ! is_array($request->input('variants'))) {
            $this->deleteVariants($product->variants()->get());
            return;
        }

        $variantsData = $request->input('variants', []);

        $keepIds = [];
        foreach ($variantsData as $index => $vData) {
            if (! is_array($vData)) {
                continue;
            }

            $attributes = [];
            if (!empty($vData['options']) && is_array($vData['options'])) {
                foreach ($vData['options'] as $opt) {
                    if (!empty($opt['name'])) {
                        $attributes[$opt['name']] = $opt['value'] ?? '';
                    }
                }
            }

            // Scoped to this product, so a posted id can never touch another product's variant.
            $variant = !empty($vData['id']) ? $product->variants()->find($vData['id']) : null;
            $images = $variant ? array_values((array) ($variant->images ?? [])) : [];

            if ($request->hasFile("variant_images.{$index}")) {
                $optimizer->delete(...$images);
                $images = [$optimizer->store($request->file("variant_images.{$index}"), 'products')];
            }

            $payload = [
                'attributes' => $attributes,
                'sku' => !empty($vData['sku']) ? trim($vData['sku']) : null,
                'current_price' => !empty($vData['current_price']) ? $vData['current_price'] : 0,
                'original_price' => !empty($vData['original_price']) ? $vData['original_price'] : null,
                'stock' => !empty($vData['stock']) ? (int)$vData['stock'] : 0,
                'images' => $images,
            ];

            if ($variant) {
                $variant->update($payload);
            } else {
                $variant = $product->variants()->create($payload);
            }
            $keepIds[] = $variant->id;
        }

        // Only variants removed in the form are deleted (together with their image files).
        $this->deleteVariants($product->variants()->whereNotIn('id', $keepIds)->get());
    }

    private function deleteVariants($variants): void
    {
        foreach ($variants as $variant) {
            app(ImageOptimizer::class)->delete(...array_values((array) ($variant->images ?? [])));
            $variant->delete();
        }
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        // Validate the slug that will actually be stored, not the raw input
        // ("QA Image Product" → "qa-image-product"). Unusable input → auto slug.
        $rawSlug = $request->input('slug');
        $request->merge(['slug' => is_string($rawSlug) && Str::slug($rawSlug) !== '' ? Str::slug($rawSlug) : null]);

        $skuRule = function ($attribute, $value, $fail) use ($product) {
            if (is_string($value) && trim($value) !== '' && $this->skuTaken($value, $product?->id)) {
                $fail('The SKU "'.$value.'" is already used by another product or variant.');
            }
        };

        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'extra_categories' => ['nullable', 'array'],
            'extra_categories.*' => ['integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product)],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'old_price' => ['nullable', 'numeric', 'min:0', Rule::when(is_numeric($request->input('price')), 'gt:price')],
            'stock' => ['required', 'integer', 'min:0'],
            'sku' => ['nullable', 'string', 'max:100', $skuRule],
            'weight' => ['nullable', 'string', 'max:100'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'reviews_count' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_best_seller' => ['sometimes', 'boolean'],
            'is_new_arrival' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'main_image' => ['nullable', 'image', 'max:10240'],
            // YouTube link (watch / youtu.be / shorts / embed) shown on the product page.
            'video_url' => ['nullable', 'string', 'max:255', 'regex:~^(https?://)?(www\.|m\.)?(youtube\.com|youtube-nocookie\.com|youtu\.be)/~i'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'mimes:jpeg,jpg,png,webp,gif,mp4,mov,webm,ogv,ogg,m4v,avi,mkv,3gp', 'max:20480'],
            'has_variants' => ['sometimes', 'boolean'],
            'variants' => ['nullable', 'array'],
            'variants.*.current_price' => ['exclude_unless:has_variants,1', 'required', 'numeric', 'min:0'],
            'variants.*.original_price' => ['exclude_unless:has_variants,1', 'nullable', 'numeric', 'min:0'],
            'variants.*.stock' => ['exclude_unless:has_variants,1', 'nullable', 'integer', 'min:0'],
            'variants.*.sku' => ['exclude_unless:has_variants,1', 'nullable', 'string', 'max:100', 'distinct:ignore_case', $skuRule],
            'variant_images' => ['nullable', 'array'],
            'variant_images.*' => ['nullable', 'image', 'max:10240'],

            // SEO Metadata
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],

            // Sales & Rating Metrics Strategy
            'sales_metrics_mode' => ['nullable', 'string', 'in:organic,optimized'],
            'base_sold_count' => ['nullable', 'integer', 'min:0'],
            'sales_start_date' => ['nullable', 'date'],
            'daily_sales_volume' => ['nullable', 'integer', 'min:0'],

            'rating_metrics_mode' => ['nullable', 'string', 'in:organic,optimized'],
            'base_reviews_count' => ['nullable', 'integer', 'min:0'],
            'rating_start_date' => ['nullable', 'date'],
            'rating_interval_days' => ['nullable', 'integer', 'min:1'],
            'ratings_per_interval' => ['nullable', 'integer', 'min:0'],
            'min_rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'max_rating' => ['nullable', 'numeric', 'min:0', 'max:5', Rule::when(is_numeric($request->input('min_rating')), 'gte:min_rating')],
        ], [
            'old_price.gt' => 'The old price must be higher than the price (leave it empty when there is no discount).',
            'max_rating.gte' => 'The max rating must be greater than or equal to the min rating.',
        ], [
            'main_image' => 'primary image',
            'images.*' => 'gallery file',
            'old_price' => 'old price',
            'extra_categories.*' => 'extra category',
            'variants.*.current_price' => 'variant price',
            'variants.*.original_price' => 'variant old price',
            'variants.*.stock' => 'variant stock',
            'variants.*.sku' => 'variant SKU',
            'variant_images.*' => 'variant image',
            'min_rating' => 'min rating',
            'max_rating' => 'max rating',
        ]);

        foreach (['is_featured', 'is_best_seller', 'is_new_arrival', 'is_active'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        // Set defaults if null
        $data['sales_metrics_mode'] = $data['sales_metrics_mode'] ?? 'organic';
        $data['rating_metrics_mode'] = $data['rating_metrics_mode'] ?? 'organic';
        $data['base_sold_count'] = (int) ($data['base_sold_count'] ?? 0);
        $data['daily_sales_volume'] = (int) ($data['daily_sales_volume'] ?? 2);
        $data['base_reviews_count'] = (int) ($data['base_reviews_count'] ?? 0);
        $data['rating_interval_days'] = max(1, (int) ($data['rating_interval_days'] ?? 4));
        $data['ratings_per_interval'] = max(0, (int) ($data['ratings_per_interval'] ?? 1));
        $data['min_rating'] = $data['min_rating'] ?? 4.50;
        $data['max_rating'] = $data['max_rating'] ?? 5.00;

        unset($data['images'], $data['variants'], $data['has_variants'], $data['attributes'], $data['variant_images'], $data['extra_categories']);

        return $data;
    }
}
