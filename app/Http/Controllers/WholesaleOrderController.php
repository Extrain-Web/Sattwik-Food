<?php

namespace App\Http\Controllers;

use App\Mail\WholesaleOrderMail;
use App\Models\WholesaleOrder;
use App\Models\WholesaleRequest;
use App\Services\TelegramNotifier;
use App\Services\WholesaleCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WholesaleOrderController extends Controller
{
    public function checkout(Request $request, WholesaleCart $cart)
    {
        $lines = $cart->lines();
        if ($lines->isEmpty()) {
            return redirect()->route('wholesale.cart')->with('wholesale_error', 'Your wholesale cart is empty.');
        }

        $user = $request->user();
        $application = WholesaleRequest::where('user_id', $user->id)->latest()->first();
        $last = $user->wholesaleOrders()->latest()->first();

        return view('wholesale.checkout', [
            'lines' => $lines,
            'totals' => $cart->totals($lines),
            'prefill' => [
                'name' => $last->name ?? $user->name,
                'company_name' => $last->company_name ?? $application?->company_name,
                'phone' => $last->phone ?? $user->phone ?? $application?->phone,
                'email' => $last->email ?? $user->email,
                'city' => $last->city ?? $user->city ?? $application?->city,
                'address' => $last->address ?? $user->address,
            ],
        ]);
    }

    public function store(Request $request, WholesaleCart $cart, TelegramNotifier $telegram)
    {
        // Text fields sent as arrays (name[]=…) count as empty, so the form can be shown again.
        $request->merge(array_map(fn ($v) => is_array($v) ? null : $v, $request->only(['name', 'company_name', 'phone', 'email', 'city', 'address', 'note'])));
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(?:\+?88)?01[3-9]\d{8}$|^\+?\d{8,15}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], ['phone.regex' => 'Please enter a valid phone number (e.g. 01700000000).']);

        $lines = $cart->lines();
        if ($lines->isEmpty()) {
            return redirect()->route('wholesale.cart')->with('wholesale_error', $cart->removed
                ? implode(', ', $cart->removed).' is no longer available, so your wholesale cart is now empty.'
                : 'Your wholesale cart is empty.');
        }
        // Something left the catalog since the cart page: let the customer review before ordering.
        if ($cart->removed) {
            return redirect()->route('wholesale.cart')->with('wholesale_error', implode(', ', $cart->removed).' is no longer available and was removed from your cart. Please check your cart and place the order again.');
        }
        $totals = $cart->totals($lines);
        // wholesale_orders.total is decimal(14,2).
        if ($totals['total'] >= 1e12) {
            return redirect()->route('wholesale.cart')->with('wholesale_error', 'This order is too large to place online. Please reduce the quantities or contact our wholesale team.');
        }

        $order = DB::transaction(function () use ($data, $lines, $totals, $request) {
            $order = WholesaleOrder::create($data + [
                'order_number' => 'TMP-'.uniqid(),
                'user_id' => $request->user()->id,
                'total_cases' => $totals['cases'],
                'total_units' => $totals['units'],
                'total' => $totals['total'],
                'status' => 'pending',
            ]);

            foreach ($lines as $line) {
                $p = $line->product;
                $order->items()->create([
                    'wholesale_product_id' => $p->id,
                    'product_name' => $p->name,
                    'sku' => $p->sku,
                    'size' => $p->size,
                    'sales_unit' => $p->sales_unit,
                    'case_qty' => $p->case_qty,
                    'cases' => $line->cases,
                    'units' => $line->units,
                    'unit_price' => $line->unit_price,
                    'subtotal' => $line->subtotal,
                ]);
            }

            return $order;
        });

        $cart->clear();
        $order = $order->fresh('items');
        rescue(fn () => $telegram->wholesaleOrder($order), report: false);
        WholesaleOrderMail::notify($order);

        return redirect()->route('wholesale.orders.show', $order)->with('wholesale_placed', true);
    }

    public function index(Request $request)
    {
        return view('wholesale.orders', [
            'orders' => $request->user()->wholesaleOrders()->withCount('items')->latest()->paginate(15),
        ]);
    }

    public function show(Request $request, WholesaleOrder $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return view('wholesale.order', ['order' => $order->load('items.product')]);
    }
}
