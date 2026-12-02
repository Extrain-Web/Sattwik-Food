<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::flatTree();
        $categories->load('parent');
        $categories->loadCount('children');

        // Products that block a delete (in the category or any subcategory, main or extra).
        $productCounts = $categories->mapWithKeys(fn (Category $c) => [$c->id => $c->productCountWithDescendants()]);

        return view('admin.categories.index', compact('categories', 'productCounts'));
    }

    public function create()
    {
        $parents = Category::flatTree();

        return view('admin.categories.create', compact('parents'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            $data['image'] = app(\App\Services\ImageOptimizer::class)->store($request->file('image'), 'categories');
        }

        $data['slug'] = $this->uniqueSlug($data['name']);
        // New categories go to the end of the homepage section order (0 would sort first).
        $data['home_order'] = (int) Category::max('home_order') + 1;

        Category::create($data);

        return redirect()->route('admin.categories.index')->with('status', 'Category created successfully.');
    }

    public function edit(Category $category)
    {
        // A category can't be moved under itself or one of its own descendants.
        $excluded = [$category->id, ...$category->descendantIds()];
        $parents = Category::flatTree()->reject(fn (Category $c) => in_array($c->id, $excluded))->values();

        return view('admin.categories.edit', compact('category', 'parents'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validated($request, $category);

        if ($request->hasFile('image')) {
            if ($category->image && ! str_starts_with($category->image, 'http')) {
                Storage::disk('public')->delete($category->image);
            }
            $data['image'] = app(\App\Services\ImageOptimizer::class)->store($request->file('image'), 'categories');
        }

        // Keep the slug (and old /shop?category= links) stable unless the name changed.
        if ($data['name'] !== $category->name || $category->slug === '' || $category->slug === null) {
            $data['slug'] = $this->uniqueSlug($data['name'], $category->id);
        }

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('status', 'Category updated successfully.');
    }

    public function destroy(Category $category)
    {
        $count = $category->productCountWithDescendants();

        if ($count > 0) {
            return back()->withErrors([
                'category' => "\"{$category->name}\" still has {$count} ".Str::plural('product', $count)
                    .' (including its subcategories). Move or delete '.($count === 1 ? 'it' : 'them').' first.',
            ]);
        }

        if ($category->image && ! str_starts_with($category->image, 'http')) {
            Storage::disk('public')->delete($category->image);
        }

        // Direct subcategories are promoted to top level by the parent_id foreign key.
        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', 'Category deleted successfully.');
    }

    public function toggleHome(Category $category)
    {
        $category->update(['show_on_home' => !$category->show_on_home]);

        return response()->json([
            'show_on_home' => $category->show_on_home,
            'message' => $category->show_on_home ? 'Category added to homepage.' : 'Category removed from homepage.',
        ]);
    }

    /** Slug from the name, made unique with -2, -3 …; random fallback when the name has no usable characters. */
    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category-'.Str::lower(Str::random(4));
        $slug = $base;
        $i = 2;

        while (Category::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $excluded = $category ? [$category->id, ...$category->descendantIds()] : [];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => [
                'nullable',
                'integer',
                'exists:categories,id',
                function ($attribute, $value, $fail) use ($excluded) {
                    if (in_array((int) $value, $excluded, true)) {
                        $fail('A category cannot be placed under itself or one of its own subcategories.');
                    }
                },
            ],
            'image' => ['nullable', 'image', 'max:2048'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
            'show_on_home' => ['sometimes', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ]);

        $data['parent_id'] = $data['parent_id'] ?? null;
        $data['is_active'] = $request->boolean('is_active');
        $data['show_on_home'] = $request->boolean('show_on_home');
        $data['sort_order'] = $request->integer('sort_order');
        unset($data['image']);

        return $data;
    }
}
