<?php

namespace App\Http\Controllers;

use App\Models\AbandonedCheckout;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderTrackingController extends Controller
{
    public function index(Request $request)
    {
        $order = null;
        $searched = false;

        $number = is_string($request->query('order_number')) ? strtoupper(trim($request->query('order_number'))) : '';
        $phone = is_string($request->query('phone')) ? AbandonedCheckout::normalizePhone($request->query('phone')) : null;

        if ($number !== '') {
            $searched = true;

            // The phone used on the order must match too, so an order number alone
            // never reveals someone's name, phone and address.
            if ($phone) {
                $order = Order::with('items')
                    ->where('order_number', $number)
                    ->get()
                    ->first(fn (Order $o) => AbandonedCheckout::normalizePhone($o->phone) === $phone);
            }
        }

        $phoneMissing = $searched && ! $phone;

        return view('track-order', compact('order', 'searched', 'phoneMissing'));
    }
}
