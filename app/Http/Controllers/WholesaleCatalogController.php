<?php

namespace App\Http\Controllers;

use App\Models\WholesaleProduct;
use App\Models\WholesaleSection;
use Illuminate\Http\Request;

/** Public wholesale catalog. Everyone sees the products; only verified wholesalers see prices. */
class WholesaleCatalogController extends Controller
{
    public function index(Request $request)
    {
        // Only plain string values; ?q[]=… and the like are ignored.
        $search = is_string($q = $request->query('q')) ? trim($q) : '';
        $current = is_string($s = $request->query('section')) && $s !== '' ? $s : null;

        $sections = WholesaleSection::active()->ordered()->get();

        // Unknown or hidden section: back to the full catalog instead of "coming soon".
        if ($current && ! $sections->contains('slug', $current)) {
            return redirect()->route('wholesale', array_filter(['q' => $search ?: null]))
                ->with('wholesale_error', 'That section was not found. Showing all wholesale products.');
        }

        $products = WholesaleProduct::active()
            ->where(fn ($q) => $q->whereNull('wholesale_section_id')
                ->orWhereIn('wholesale_section_id', $sections->pluck('id')))
            ->searchIn($search, ['name', 'sku', 'brand'])
            ->ordered()
            ->get();

        // Group into the admin's sections (in their order), unsectioned products last.
        $groups = $sections
            ->when($current, fn ($c) => $c->where('slug', $current))
            ->map(fn ($s) => (object) ['section' => $s, 'title' => $s->name, 'products' => $products->where('wholesale_section_id', $s->id)->values()])
            ->filter(fn ($g) => $g->products->isNotEmpty())
            ->values();

        if (! $current) {
            $others = $products->whereNull('wholesale_section_id')->values();
            if ($others->isNotEmpty()) {
                $groups->push((object) ['section' => null, 'title' => $groups->isEmpty() ? 'All products' : 'Other products', 'products' => $others]);
            }
        }

        return view('wholesale.index', [
            'groups' => $groups,
            'sections' => $sections->filter(fn ($s) => $products->contains('wholesale_section_id', $s->id))->values(),
            'current' => $current,
            'search' => $search,
            'productCount' => $products->count(),
            'canSeePrice' => $this->canSeePrice($request),
        ]);
    }

    public function show(Request $request, WholesaleProduct $product)
    {
        $canSeePrice = $this->canSeePrice($request);
        // Inactive products and products in a hidden section are only visible to staff.
        abort_unless($request->user()?->isStaff() || WholesaleProduct::visible()->whereKey($product->id)->exists(), 404);

        $product->load('images', 'section');

        $related = WholesaleProduct::visible()
            ->where('id', '!=', $product->id)
            ->when($product->wholesale_section_id, fn ($q) => $q->where('wholesale_section_id', $product->wholesale_section_id))
            ->ordered()
            ->take(4)
            ->get();

        return view('wholesale.show', compact('product', 'related', 'canSeePrice'));
    }

    private function canSeePrice(Request $request): bool
    {
        $user = $request->user();

        return $user && ($user->isWholesaler() || $user->isStaff());
    }
}
