<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WholesaleProduct;
use App\Models\WholesaleProductImage;
use App\Models\WholesaleSection;
use App\Services\ImageOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class WholesaleProductController extends Controller
{
    public function index(Request $request)
    {
        // Only plain string values; ?search[]=... and the like are ignored.
        $search = is_string($s = $request->query('search')) ? trim($s) : '';
        $section = is_string($s = $request->query('section')) ? $s : null;

        $products = WholesaleProduct::with('section')
            ->searchIn($search, ['name', 'sku', 'brand'])
            ->when($section === 'none', fn ($q) => $q->whereNull('wholesale_section_id'))
            ->when(is_numeric($section), fn ($q) => $q->where('wholesale_section_id', $section))
            ->ordered()
            ->paginate(20)
            ->withQueryString();

        return view('admin.wholesale-products.index', [
            'products' => $products,
            'sections' => WholesaleSection::ordered()->get(),
            'search' => $search,
            'section' => $section,
            'total' => WholesaleProduct::count(),
            'activeCount' => WholesaleProduct::where('is_active', true)->count(),
        ]);
    }

    public function create()
    {
        return view('admin.wholesale-products.create', [
            'product' => new WholesaleProduct(['sales_unit' => 'EA', 'case_qty' => 12, 'min_cases' => 1, 'in_stock' => true, 'is_active' => true]),
            'sections' => WholesaleSection::ordered()->get(),
        ]);
    }

    public function store(Request $request, ImageOptimizer $images)
    {
        $product = WholesaleProduct::create($this->validated($request));
        $this->saveImages($request, $product, $images);

        return redirect()->route('admin.wholesale-products.index')->with('status', "\"{$product->name}\" added to the wholesale catalog.");
    }

    public function edit(WholesaleProduct $product)
    {
        return view('admin.wholesale-products.edit', [
            'product' => $product->load('images'),
            'sections' => WholesaleSection::ordered()->get(),
        ]);
    }

    public function update(Request $request, WholesaleProduct $product, ImageOptimizer $images)
    {
        // The slug stays as it was on rename, so links already shared keep working.
        $product->update($this->validated($request, $product));
        $this->saveImages($request, $product, $images);

        return redirect()->route('admin.wholesale-products.edit', $product)->with('status', 'Product updated.');
    }

    public function destroy(WholesaleProduct $product)
    {
        $name = $product->name;
        $product->delete();

        return redirect()->route('admin.wholesale-products.index')->with('status', "\"{$name}\" deleted.");
    }

    public function destroyImage(WholesaleProduct $product, WholesaleProductImage $image)
    {
        abort_unless($image->wholesale_product_id === $product->id, 404);
        Storage::disk('public')->delete($image->image);
        $image->delete();

        return back()->with('status', 'Picture removed.');
    }

    private function validated(Request $request, ?WholesaleProduct $product = null): array
    {
        // Text fields sent as arrays (name[]=…) count as empty, so the form can be shown again.
        $request->merge(array_map(fn ($v) => is_array($v) ? null : $v, $request->only(['name', 'wholesale_section_id', 'brand', 'sku', 'size', 'sales_unit', 'case_qty', 'min_cases', 'price', 'description', 'sort_order'])));
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'wholesale_section_id' => ['nullable', 'integer', 'exists:wholesale_sections,id'],
            'brand' => ['nullable', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:80'],
            'size' => ['nullable', 'string', 'max:60'],
            'sales_unit' => ['required', Rule::in(WholesaleProduct::SALES_UNITS)],
            'case_qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'min_cases' => ['required', 'integer', 'min:1', 'max:10000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'description' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => [$product?->image ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'gallery' => ['nullable', 'array', 'max:8'],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'image.required' => 'Please add a main product picture.',
        ]);

        unset($data['image'], $data['gallery']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['in_stock'] = $request->boolean('in_stock');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function saveImages(Request $request, WholesaleProduct $product, ImageOptimizer $images): void
    {
        if ($file = $request->file('image')) {
            $old = $product->image;
            $product->update(['image' => $images->store($file, 'wholesale')]);
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        $next = (int) $product->images()->max('sort_order');
        foreach ((array) $request->file('gallery', []) as $file) {
            $product->images()->create(['image' => $images->store($file, 'wholesale'), 'sort_order' => ++$next]);
        }
    }
}
