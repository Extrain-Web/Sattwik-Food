<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComboItem;
use App\Models\Product;
use App\Services\ImageOptimizer;
use App\Support\ComboStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Admin → Combo Offers. A combo is a Product (is_combo = true) made of 2–4 other
 * products. Its old price is the items' regular total, its price the combo price;
 * it has no stock of its own (the items' stock is used). It sells through the
 * normal cart / checkout and shows under "কম্বো অফার" on the products page.
 */
class ComboController extends Controller
{
    private const MAX_ITEMS = 4;

    public function index()
    {
        $combos = Product::combos()->with('comboItems')->latest()->get();

        return view('admin.combos.index', compact('combos'));
    }

    public function create()
    {
        return view('admin.combos.form', ['combo' => new Product(['is_active' => true]), 'products' => $this->itemChoices(), 'rows' => []]);
    }

    public function store(Request $request, ImageOptimizer $images)
    {
        $combo = new Product(['is_combo' => true]);
        $this->save($combo, $request, $images);

        return redirect()->route('admin.combos.index')->with('status', 'কম্বো অফার তৈরি হয়েছে।');
    }

    public function edit(Product $combo)
    {
        abort_unless($combo->is_combo, 404);
        $rows = $combo->comboItems->map(fn ($i) => ['product_id' => $i->product_id, 'quantity' => $i->quantity])->all();

        return view('admin.combos.form', ['combo' => $combo, 'products' => $this->itemChoices(), 'rows' => $rows]);
    }

    public function update(Request $request, Product $combo, ImageOptimizer $images)
    {
        abort_unless($combo->is_combo, 404);
        $this->save($combo, $request, $images);

        return redirect()->route('admin.combos.index')->with('status', 'কম্বো অফার আপডেট হয়েছে।');
    }

    public function destroy(Product $combo)
    {
        abort_unless($combo->is_combo, 404);

        // Ordered before: keep it for the order history, just switch it off.
        if ($combo->orderItems()->exists()) {
            $combo->update(['is_active' => false]);

            return redirect()->route('admin.combos.index')->with('status', 'এই কম্বোর অর্ডার আছে, তাই মুছে না ফেলে বন্ধ করা হয়েছে।');
        }

        if ($combo->main_image && ! str_starts_with($combo->main_image, 'http') && ! Product::where('id', '!=', $combo->id)->where('main_image', $combo->main_image)->exists()) {
            Storage::disk('public')->delete($combo->main_image);
        }
        $combo->images()->delete();
        $combo->delete();

        return redirect()->route('admin.combos.index')->with('status', 'কম্বো অফার মুছে ফেলা হয়েছে।');
    }

    private function save(Product $combo, Request $request, ImageOptimizer $images): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'price_mode' => ['required', 'in:price,discount'],
            'combo_price' => ['nullable', 'numeric', 'min:1'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:4096'],
        ], [
            'name.required' => 'কম্বোর একটা নাম দিন।',
        ]);

        // Rows with a product, merged if the same product was picked twice.
        $rows = [];
        foreach ($data['items'] as $row) {
            $id = (int) ($row['product_id'] ?? 0);
            if ($id) {
                $rows[$id] = ($rows[$id] ?? 0) + max(1, (int) ($row['quantity'] ?? 1));
            }
        }

        $products = Product::whereIn('id', array_keys($rows))->where('is_combo', false)->get()->keyBy('id');
        $rows = array_intersect_key($rows, $products->all());

        if (count($rows) < 2 && array_sum($rows) < 2) {
            throw ValidationException::withMessages(['items' => 'কম্বোতে অন্তত ২টা পণ্য দিন (একই পণ্য ২টা হলেও চলবে)।']);
        }
        if (count($rows) > self::MAX_ITEMS) {
            throw ValidationException::withMessages(['items' => 'একটা কম্বোতে সর্বোচ্চ '.self::MAX_ITEMS.'টা আলাদা পণ্য দেওয়া যায়।']);
        }

        $regular = (float) collect($rows)->map(fn ($qty, $id) => (float) $products[$id]->price * $qty)->sum();
        $price = $data['price_mode'] === 'price'
            ? (float) ($data['combo_price'] ?? 0)
            : $regular - (float) ($data['discount'] ?? 0);

        if ($price <= 0 || $price >= $regular) {
            throw ValidationException::withMessages(['combo_price' => 'কম্বোর দাম রেগুলার মোট দামের (৳'.number_format($regular).') চেয়ে কম আর ০-এর বেশি হতে হবে।']);
        }

        $first = $products[array_key_first($rows)];
        $summary = collect($rows)->map(fn ($qty, $id) => $products[$id]->name.' × '.$qty)->implode(' + ');

        DB::transaction(function () use ($combo, $data, $rows, $products, $regular, $price, $first, $summary, $request, $images) {
            $combo->fill([
                'name' => $data['name'],
                'category_id' => $combo->category_id ?: $first->category_id,
                'price' => round($price, 2),
                'old_price' => round($regular, 2),
                'stock' => ComboStock::OWN_STOCK,
                'is_combo' => true,
                'is_active' => $request->boolean('is_active'),
                'short_description' => ($data['short_description'] ?? null) ?: $summary,
                'description' => $data['description'] ?? null,
            ]);

            if (! $combo->exists) {
                $base = Str::slug($data['name']) ?: 'combo';
                $slug = $base;
                $n = 2;
                while (Product::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$n++;
                }
                $combo->slug = Str::startsWith($slug, 'combo') ? $slug : 'combo-'.$slug;
                $combo->sales_metrics_mode = 'organic';
                $combo->rating_metrics_mode = 'organic';
            }

            if ($request->hasFile('image')) {
                $combo->main_image = $images->store($request->file('image'), 'products');
            } elseif (! $combo->main_image) {
                $combo->main_image = $first->main_image; // until a combo picture is uploaded
            }

            $combo->save();

            $combo->images()->delete();
            $combo->images()->create(['image' => $combo->main_image, 'sort_order' => 0]);

            ComboItem::where('combo_id', $combo->id)->delete();
            $i = 0;
            foreach ($rows as $productId => $qty) {
                ComboItem::create(['combo_id' => $combo->id, 'product_id' => $productId, 'quantity' => $qty, 'sort_order' => $i++]);
            }
        });
    }

    private function itemChoices()
    {
        return Product::where('is_combo', false)->orderByDesc('is_active')->orderBy('name')->get(['id', 'name', 'price', 'is_active', 'stock', 'main_image']);
    }
}
