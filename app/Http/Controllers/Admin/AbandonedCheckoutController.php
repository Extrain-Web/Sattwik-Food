<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbandonedCheckout;
use App\Models\Product;
use Illuminate\Http\Request;

/** Admin → Orders → Incomplete Orders (abandoned checkouts). */
class AbandonedCheckoutController extends Controller
{
    private const TABS = ['abandoned', 'live', 'contacted', 'recovered', 'lost', 'all'];

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'abandoned';

        $query = AbandonedCheckout::query()->with('order:id,order_number');

        match ($tab) {
            'abandoned' => $query->abandoned()->where('status', 'new'),
            'live' => $query->inProgress(),
            'contacted', 'recovered', 'lost' => $query->where('status', $tab),
            default => null,
        };

        if (! is_string($request->query('search'))) {
            $request->query->remove('search'); // ?search[]=x: ignore it (the view echoes it back)
        }
        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('phone', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $checkouts = $query->latest('last_activity_at')->paginate(20)->withQueryString();

        $counts = [
            'abandoned' => AbandonedCheckout::abandoned()->where('status', 'new')->count(),
            'live' => AbandonedCheckout::inProgress()->count(),
            'contacted' => AbandonedCheckout::where('status', 'contacted')->count(),
            'recovered' => AbandonedCheckout::where('status', 'recovered')->count(),
            'lost' => AbandonedCheckout::where('status', 'lost')->count(),
            'all' => AbandonedCheckout::count(),
        ];

        $stats = [
            'open_value' => (float) AbandonedCheckout::abandoned()->sum('subtotal'),
            'recovered_value' => (float) AbandonedCheckout::where('status', 'recovered')->sum('subtotal'),
            'recovery_rate' => ($counts['recovered'] + $counts['abandoned'] + $counts['contacted'] + $counts['lost']) > 0
                ? round($counts['recovered'] * 100 / ($counts['recovered'] + $counts['abandoned'] + $counts['contacted'] + $counts['lost']))
                : 0,
        ];

        return view('admin.abandoned-checkouts.index', compact('checkouts', 'counts', 'stats', 'tab'));
    }

    public function update(Request $request, AbandonedCheckout $abandonedCheckout)
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:new,contacted,lost'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        if (isset($data['status']) && $abandonedCheckout->status !== 'recovered') {
            $abandonedCheckout->status = $data['status'];
            if ($data['status'] === 'contacted' && ! $abandonedCheckout->contacted_at) {
                $abandonedCheckout->contacted_at = now();
            }
        }
        if ($request->has('admin_note')) {
            $abandonedCheckout->admin_note = $data['admin_note'] ?? null;
        }
        $abandonedCheckout->save();

        return back()->with('status', 'Incomplete order updated.');
    }

    /** Open "Create Order" pre-filled with this customer and cart. */
    public function convert(AbandonedCheckout $abandonedCheckout)
    {
        abort_if($abandonedCheckout->status === 'recovered', 404);

        $activeIds = Product::active()->pluck('id')->all();
        $items = collect($abandonedCheckout->items)
            ->filter(fn ($item) => in_array($item['product_id'] ?? null, $activeIds))
            ->map(fn ($item) => [
                'product_id' => (string) $item['product_id'],
                'quantity' => (int) $item['quantity'],
                // Keep the size/colour the customer picked.
                'options' => is_array($item['options'] ?? null) ? array_filter($item['options'], 'is_scalar') : [],
            ])
            ->values()
            ->all();

        $notes = trim(($abandonedCheckout->notes ? $abandonedCheckout->notes."\n" : '')
            ."Recovered from incomplete order #{$abandonedCheckout->id}");

        return redirect()->route('admin.orders.create')->withInput([
            'name' => $abandonedCheckout->name,
            'phone' => $abandonedCheckout->phone,
            'email' => $abandonedCheckout->email,
            'address' => $abandonedCheckout->address,
            'city' => $abandonedCheckout->city,
            'thana' => $abandonedCheckout->thana,
            'notes' => $notes,
            'items' => $items,
            'abandoned_checkout_id' => $abandonedCheckout->id,
        ]);
    }

    public function destroy(AbandonedCheckout $abandonedCheckout)
    {
        $abandonedCheckout->delete();

        return back()->with('status', 'Incomplete order deleted.');
    }
}
