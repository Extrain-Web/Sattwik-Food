<?php

namespace App\Http\Controllers;

use App\Models\AbandonedCheckout;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Saves what the shopper has typed on the checkout page (once the phone
 * number is valid) together with the cart, so an unfinished checkout can be
 * followed up from Admin → Orders → Incomplete Orders.
 */
class CheckoutCaptureController extends Controller
{
    public function __invoke(Request $request, Cart $cart)
    {
        // Text fields only: an array (name[]=x) is treated as empty rather than crashing.
        $text = fn (string $key) => is_string($request->input($key)) ? $request->input($key) : '';

        $phone = AbandonedCheckout::normalizePhone($text('phone'));
        $items = $cart->items();

        if (! $phone || $items->isEmpty()) {
            return response()->noContent();
        }

        $clean = fn (string $key, int $max) => Str::limit(trim(strip_tags($text($key))), $max, '') ?: null;

        $data = [
            'session_key' => $request->session()->getId(),
            'user_id' => $request->user()?->id,
            'name' => $clean('name', 255),
            'phone' => $phone,
            'email' => filter_var($text('email'), FILTER_VALIDATE_EMAIL) ? Str::limit(trim($text('email')), 255, '') : null,
            'address' => $clean('address', 255),
            'city' => $clean('city', 100),
            'thana' => $clean('thana', 100),
            'notes' => $clean('notes', 1000),
            'items' => $items->map(fn ($item) => [
                'product_id' => $item->product->id,
                'name' => $item->product->name,
                'image' => $item->product->main_image,
                'price' => (float) $item->price,
                'quantity' => (int) $item->quantity,
                'options' => $item->options ?: null,
            ])->values()->all(),
            'subtotal' => $cart->subtotal(),
            'ip_address' => $request->ip(),
            'last_activity_at' => now(),
        ];

        // Same visit → same row. Otherwise reuse this phone's open row from the last day.
        $checkout = AbandonedCheckout::whereKey($request->session()->get('abandoned_checkout_id'))
            ->whereIn('status', ['new', 'contacted', 'lost'])
            ->first()
            ?? AbandonedCheckout::where('phone', $phone)
                ->whereIn('status', ['new', 'contacted', 'lost'])
                ->where('last_activity_at', '>=', now()->subDay())
                ->latest('last_activity_at')
                ->first();

        if ($checkout) {
            // The shopper came back: a "lost" lead is live again.
            if ($checkout->status === 'lost') {
                $data['status'] = 'new';
            }
            $checkout->update($data);
        } else {
            $checkout = AbandonedCheckout::create($data + ['status' => 'new']);
        }

        $request->session()->put('abandoned_checkout_id', $checkout->id);

        return response()->noContent();
    }
}
