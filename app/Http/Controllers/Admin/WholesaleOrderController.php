<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WholesaleOrder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WholesaleOrderController extends Controller
{
    public function index(Request $request)
    {
        // Only plain string values; ?search[]=... and the like are ignored.
        $search = is_string($s = $request->query('search')) ? trim($s) : '';
        $status = is_string($s = $request->query('status')) && array_key_exists($s, WholesaleOrder::STATUSES) ? $s : null;

        $orders = WholesaleOrder::withCount('items')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->searchIn($search, ['order_number', 'name', 'company_name', 'phone'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = WholesaleOrder::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.wholesale-orders.index', compact('orders', 'counts', 'status', 'search'));
    }

    public function show(WholesaleOrder $order)
    {
        return view('admin.wholesale-orders.show', ['order' => $order->load('items.product', 'user')]);
    }

    public function update(Request $request, WholesaleOrder $order)
    {
        // Text fields sent as arrays (name[]=…) count as empty, so the form can be shown again.
        $request->merge(array_map(fn ($v) => is_array($v) ? null : $v, $request->only(['status', 'admin_note'])));
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(WholesaleOrder::STATUSES))],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $order->update($data);

        return back()->with('status', "Order {$order->order_number} updated to {$order->status_label}.");
    }

    public function destroy(WholesaleOrder $order)
    {
        $number = $order->order_number;
        $order->delete();

        return redirect()->route('admin.wholesale-orders.index')->with('status', "Order {$number} deleted.");
    }
}
