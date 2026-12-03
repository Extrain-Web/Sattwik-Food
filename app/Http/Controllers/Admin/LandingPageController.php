<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\Product;
use App\Services\ImageOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Admin → Landing Pages: build, copy, switch on/off and delete /{slug} campaign pages. */
class LandingPageController extends Controller
{
    private const GALLERY_SLOTS = 4;

    public function index()
    {
        $pages = LandingPage::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.landing-pages.index', compact('pages'));
    }

    public function create()
    {
        $page = new LandingPage([
            'is_active' => true,
            'show_in_menu' => false,
            'show_faq' => true,
            'sort_order' => (LandingPage::max('sort_order') ?? 0) + 1,
            'kicker' => 'Sattwik Foods-এর',
            'ribbon' => 'স্বাদে ও ঘ্রাণে অতুলনীয়',
        ]);

        return view('admin.landing-pages.form', ['page' => $page, 'products' => $this->productChoices()]);
    }

    public function store(Request $request, ImageOptimizer $images)
    {
        $page = new LandingPage;
        $this->fill($page, $request, $images);
        $page->save();
        $this->forgetMenu();

        return redirect()->route('admin.landing-pages.index')->with('status', 'ল্যান্ডিং পেজ তৈরি হয়েছে।');
    }

    public function edit(LandingPage $landingPage)
    {
        return view('admin.landing-pages.form', ['page' => $landingPage, 'products' => $this->productChoices()]);
    }

    public function update(Request $request, LandingPage $landingPage, ImageOptimizer $images)
    {
        $this->fill($landingPage, $request, $images);
        $landingPage->save();
        $this->forgetMenu();

        return redirect()->route('admin.landing-pages.index')->with('status', 'ল্যান্ডিং পেজ আপডেট হয়েছে।');
    }

    /** Copy a page (switched off, with a free slug) to start a new campaign from it. */
    public function duplicate(LandingPage $landingPage)
    {
        $copy = $landingPage->replicate();
        $copy->name = $landingPage->name.' (কপি)';
        $copy->slug = $this->uniqueSlug($landingPage->slug.'-copy');
        $copy->is_active = false;
        $copy->show_in_menu = false;
        $copy->save();

        return redirect()->route('admin.landing-pages.edit', $copy)->with('status', 'কপি তৈরি হয়েছে — এখন এডিট করে চালু করুন।');
    }

    public function toggle(LandingPage $landingPage)
    {
        $landingPage->update(['is_active' => ! $landingPage->is_active]);
        $this->forgetMenu();

        return back()->with('status', $landingPage->is_active ? 'পেজ চালু হয়েছে।' : 'পেজ বন্ধ হয়েছে।');
    }

    public function destroy(LandingPage $landingPage)
    {
        $landingPage->delete();
        $this->forgetMenu();

        return redirect()->route('admin.landing-pages.index')->with('status', 'ল্যান্ডিং পেজ মুছে ফেলা হয়েছে।');
    }

    private function fill(LandingPage $page, Request $request, ImageOptimizer $images): void
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('name')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::notIn(LandingPage::RESERVED_SLUGS),
                Rule::unique('landing_pages', 'slug')->ignore($page->id)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'kicker' => ['nullable', 'string', 'max:120'],
            'headline' => ['required', 'string', 'max:120'],
            'ribbon' => ['nullable', 'string', 'max:120'],
            'points' => ['nullable', 'string', 'max:2000'],
            'hero_image' => ['nullable', 'image', 'max:4096'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'why_title' => ['nullable', 'string', 'max:150'],
            'why_points' => ['nullable', 'string', 'max:2000'],
            'gallery_title' => ['nullable', 'string', 'max:150'],
            'gallery_caption' => ['nullable', 'array'],
            'gallery_caption.*' => ['nullable', 'string', 'max:120'],
            'gallery_image' => ['nullable', 'array'],
            'gallery_image.*' => ['nullable', 'image', 'max:4096'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ], [
            'slug.not_in' => 'এই URL সাইটের অন্য পেজের সাথে মিলে যায় — অন্য একটা দিন।',
            'slug.unique' => 'এই URL আগে থেকেই আরেকটা ল্যান্ডিং পেজে আছে।',
            'slug.regex' => 'URL-এ শুধু ইংরেজি ছোট হাতের অক্ষর, সংখ্যা আর হাইফেন (-) দিন।',
            'slug.required' => 'পেজের URL দিন (ইংরেজিতে, যেমন: gawa-ghee)।',
        ]);

        $page->fill([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
            'show_in_menu' => $request->boolean('show_in_menu'),
            'show_faq' => $request->boolean('show_faq'),
            'kicker' => $data['kicker'] ?? null,
            'headline' => $data['headline'],
            'ribbon' => $data['ribbon'] ?? null,
            'points' => $data['points'] ?? null,
            'product_ids' => array_values(array_map('intval', $data['product_ids'] ?? [])),
            'why_title' => $data['why_title'] ?? null,
            'why_points' => $data['why_points'] ?? null,
            'gallery_title' => $data['gallery_title'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
        ]);

        // Hero picture: upload replaces, "remove" clears.
        if ($request->hasFile('hero_image')) {
            $this->deleteStored($page->hero_image);
            $page->hero_image = $images->store($request->file('hero_image'), 'landing');
        } elseif ($request->boolean('remove_hero_image')) {
            $this->deleteStored($page->hero_image);
            $page->hero_image = null;
        }

        // Gallery: fixed slots, each with a picture and a caption.
        $old = $page->gallery ?? [];
        $gallery = [];
        for ($i = 0; $i < self::GALLERY_SLOTS; $i++) {
            $image = $old[$i]['image'] ?? null;
            if ($request->hasFile("gallery_image.$i")) {
                $this->deleteStored($image);
                $image = $images->store($request->file("gallery_image.$i"), 'landing');
            } elseif ($request->boolean("gallery_remove.$i")) {
                $this->deleteStored($image);
                $image = null;
            }
            $caption = trim((string) ($request->input("gallery_caption.$i") ?? ''));
            if ($image) {
                $gallery[] = ['image' => $image, 'caption' => $caption];
            }
        }
        $page->gallery = $gallery;
    }

    /** Products the admin can put on a landing page (combos included). */
    private function productChoices()
    {
        return Product::orderByDesc('is_active')->orderBy('is_combo')->orderBy('price')->get(['id', 'name', 'price', 'is_active', 'is_combo', 'main_image']);
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base;
        $n = 2;
        while (LandingPage::where('slug', $slug)->exists() || in_array($slug, LandingPage::RESERVED_SLUGS, true)) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    /** Remove an uploaded picture (bundled images/… files are left alone). */
    private function deleteStored(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'images/') && ! str_starts_with($path, 'http')) {
            // A copied page may share the file — only delete it if no other page uses it.
            $inUse = LandingPage::where('hero_image', $path)->count() + LandingPage::where('gallery', 'like', '%'.str_replace('/', '\\\\/', $path).'%')->count();
            if ($inUse <= 1) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    private function forgetMenu(): void
    {
        Cache::forget('nav:landing_pages');
    }
}
