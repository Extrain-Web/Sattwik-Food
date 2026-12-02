<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WholesaleSection;
use Illuminate\Http\Request;

class WholesaleSectionController extends Controller
{
    public function index()
    {
        return view('admin.wholesale-sections.index', [
            'sections' => WholesaleSection::withCount('products')->ordered()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['sort_order'] ??= (int) WholesaleSection::max('sort_order') + 1;
        WholesaleSection::create($data);

        return back()->with('status', 'Section added.');
    }

    public function update(Request $request, WholesaleSection $section)
    {
        $data = $this->validated($request);
        $data['sort_order'] ??= $section->sort_order; // empty "Order" box keeps the current position
        $section->update($data);

        return back()->with('status', 'Section updated.');
    }

    public function destroy(WholesaleSection $section)
    {
        $count = $section->products()->count();
        $section->delete(); // products keep existing, they just lose their section

        return back()->with('status', $count
            ? "Section deleted. Its {$count} product(s) are now under \"Other products\"."
            : 'Section deleted.');
    }

    private function validated(Request $request): array
    {
        // Text fields sent as arrays (name[]=…) count as empty, so the form can be shown again.
        $request->merge(array_map(fn ($v) => is_array($v) ? null : $v, $request->only(['name', 'sort_order'])));
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
