<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public function index()
    {
        // Repair any older page saved with an empty slug, so it can be edited or deleted again.
        Page::where(fn ($q) => $q->whereNull('slug')->orWhere('slug', ''))->get()
            ->each(fn (Page $page) => $page->update(['slug' => $this->uniqueSlug((string) $page->title, $page)]));

        $pages = Page::orderBy('sort_order')->orderBy('title')->get();

        return view('admin.pages.index', compact('pages'));
    }

    public function create()
    {
        return view('admin.pages.create', ['page' => new Page(['is_active' => true, 'show_in_footer' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        Page::create($data);

        return redirect()->route('admin.pages.index')->with('status', 'Page created successfully.');
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        $page->update($this->validated($request, $page));

        return redirect()->route('admin.pages.index')->with('status', 'Page updated successfully.');
    }

    public function destroy(Page $page)
    {
        $page->delete();

        return redirect()->route('admin.pages.index')->with('status', 'Page deleted.');
    }

    private function validated(Request $request, ?Page $page = null): array
    {
        // Normalise the slug before validating, so the unique rule checks the
        // value that is actually stored. A blank (or symbol-only) slug is built
        // from the title and made unique automatically (-2, -3, ...).
        $slug = Str::slug((string) $request->input('slug'));
        $request->merge(['slug' => $slug !== '' ? $slug : $this->uniqueSlug((string) $request->input('title'), $page)]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('pages', 'slug')->ignore($page?->id)],
            'content' => ['nullable', 'string'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'show_in_footer' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['show_in_footer'] = (bool) ($data['show_in_footer'] ?? false);
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }

    /** A non-empty slug from the title, suffixed -2, -3, ... until no other page uses it. */
    private function uniqueSlug(string $title, ?Page $page = null): string
    {
        $base = rtrim(Str::limit(Str::slug($title), 240, ''), '-') ?: 'page-'.Str::lower(Str::random(6));

        $slug = $base;
        for ($i = 2; Page::where('slug', $slug)->when($page, fn ($q) => $q->whereKeyNot($page->id))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
