<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use App\Services\FacebookCapiService;
use App\Support\Ga4;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Cart $cart)
    {
        $items = $cart->items();
        $subtotal = $cart->subtotal();

        if ($dropped = $cart->pullDroppedMessage()) {
            session()->now('error', $dropped);
        }

        return view('cart', compact('items', 'subtotal'));
    }

    /** Rendered cart-items fragment for the slide-out drawer (AJAX). */
    public function partial(Cart $cart)
    {
        return response()->json($this->cartPayload($cart));
    }

    private function cartPayload(Cart $cart): array
    {
        return [
            'count' => $cart->count(),
            'subtotal' => $cart->subtotal(),
            'html' => view('partials.cart-items', [
                'items' => $cart->items(),
                'subtotal' => $cart->subtotal(),
            ])->render(),
        ];
    }

    public function add(Request $request, Cart $cart, Product $product)
    {
        if (! $product->is_active) {
            return $this->addError($request, 'Sorry, this product is no longer available.', 404);
        }

        $quantity = $request->input('quantity', 1);
        $quantity = max(1, is_scalar($quantity) ? (int) $quantity : 1);

        // Only keep "name => value" pairs; anything else (a string, nested arrays) is ignored.
        $options = $request->input('options', []);
        $options = is_array($options)
            ? array_filter($options, fn ($v, $k) => is_string($k) && is_scalar($v) && (string) $v !== '', ARRAY_FILTER_USE_BOTH)
            : [];

        // Validate options if product has attributes
        if (is_array($product->attributes)) {
            foreach ($product->attributes as $attribute) {
                if (! is_array($attribute) || empty($attribute['name'])) {
                    continue;
                }
                $values = array_filter(array_map('trim', explode(',', $attribute['values'] ?? '')));
                if (count($values) > 0 && empty($options[$attribute['name']])) {
                    return $this->addError($request, "Please select a {$attribute['name']}.");
                }
            }
        }

        // A product with variants must be bought as one of its own, active variants.
        $variant = null;
        if ($product->variants()->exists()) {
            $variants = $product->variants()->where('is_active', true)->get();
            $variantId = $request->input('variant_id');

            if (is_scalar($variantId) && filled($variantId)) {
                $variant = $variants->firstWhere('id', (int) $variantId);
            } elseif (! empty($options)) {
                $variant = $variants->first(function ($v) use ($options) {
                    if (! is_array($v->attributes)) return false;
                    foreach ($options as $k => $val) {
                        if (($v->attributes[$k] ?? null) != $val) return false;
                    }
                    return true;
                });
            }

            if (! $variant) {
                return $this->addError($request, 'Please choose an available option (size / colour) first.');
            }

            $options = is_array($variant->attributes) ? $variant->attributes : [];
        }

        $availableStock = $variant ? (int) $variant->stock : (int) $product->stock;
        $unitPrice = $variant && (float) $variant->current_price > 0 ? (float) $variant->current_price : (float) $product->price;

        // Check stock availability with what is already in the cart (all lines of this product / variant)
        $existingQty = $cart->quantityFor($product, $variant?->id);
        $totalDesired = $existingQty + $quantity;

        if ($availableStock <= 0 || $totalDesired > $availableStock) {
            $errorMsg = match (true) {
                $availableStock <= 0 => $variant ? 'Sorry, this option is out of stock.' : 'Sorry, this product is out of stock.',
                $existingQty > 0 => 'Oops! You have already added all available items into your cart.',
                default => "Sorry, only {$availableStock} left in stock.",
            };
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => $errorMsg,
                    'message' => $errorMsg,
                    'available_stock' => $availableStock,
                    'current_in_cart' => $existingQty,
                ], 422);
            }
            return back()->with('error', $errorMsg)->withErrors(['quantity' => $errorMsg]);
        }

        $cart->add($product, $quantity, $options, $variant?->id);

        // Meta AddToCart from the server too. "Buy Now" posts the id the browser
        // already used for its Pixel event, so Meta can merge the two copies.
        $pixelData = [
            'content_name' => $product->name,
            'content_ids' => [(string) $product->id],
            'content_type' => 'product',
            'value' => round($unitPrice * $quantity, 2),
            'currency' => 'BDT',
            'num_items' => (int) $quantity,
        ];
        $pixelEventId = preg_match('/^[A-Za-z0-9_-]{8,64}$/', (string) $request->input('pixel_event_id'))
            ? (string) $request->input('pixel_event_id')
            : FacebookCapiService::newEventId('atc');
        app(FacebookCapiService::class)->trackBrowserEvent('AddToCart', $pixelData, $pixelEventId, $request);

        if ($request->input('redirect') === 'checkout') {
            return redirect()->route('checkout.index');
        }

        if ($request->wantsJson()) {
            return response()->json($this->cartPayload($cart) + [
                'message' => "{$product->name} added to cart.",
                'ga' => [
                    'event' => 'add_to_cart',
                    'ecommerce' => [
                        'currency' => Ga4::currency(),
                        'value' => round($unitPrice * $quantity, 2),
                        'items' => [Ga4::item($product, array_filter([
                            'quantity' => $quantity,
                            'item_variant' => Ga4::variant($options ?: []),
                        ], fn ($v) => $v !== null))],
                    ],
                ],
                'pixel' => $pixelData + ['event_id' => $pixelEventId],
            ]);
        }

        return back()->with('status', "{$product->name} added to cart.");
    }

    /** A rejected "add to cart": JSON for the AJAX forms, a flash + redirect otherwise. */
    private function addError(Request $request, string $message, int $status = 422)
    {
        if ($request->wantsJson()) {
            return response()->json(['error' => $message, 'message' => $message], $status);
        }

        return back()->with('error', $message)->withErrors(['options' => $message]);
    }

    public function update(Request $request, Cart $cart, string $id)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0']]);

        $item = $cart->items()->firstWhere('id', $id);
        if ($item && $data['quantity'] > 0) {
            $maxStock = (int) ($item->stock ?? $item->product->stock);
            if ($data['quantity'] > $maxStock) {
                $errorMsg = 'Oops! You have already added all available items into your cart.';
                if ($request->wantsJson()) {
                    return response()->json([
                        'error' => $errorMsg,
                        'message' => $errorMsg,
                        'available_stock' => $maxStock,
                    ] + $this->cartPayload($cart), 422);
                }
                return back()->with('error', $errorMsg);
            }
        }

        $cart->update($id, $data['quantity']);

        if ($request->wantsJson()) {
            return response()->json($this->cartPayload($cart));
        }

        return back()->with('status', 'Cart updated.');
    }

    public function remove(Request $request, Cart $cart, string $id)
    {
        // Grab the line before it's gone so we can report it to GA4.
        $removed = $cart->items()->firstWhere('id', $id);

        $cart->remove($id);

        if ($request->wantsJson()) {
            $payload = $this->cartPayload($cart);

            if ($removed) {
                $payload['ga'] = [
                    'event' => 'remove_from_cart',
                    'ecommerce' => [
                        'currency' => Ga4::currency(),
                        'value' => round((float) $removed->price * $removed->quantity, 2),
                        'items' => [Ga4::cartLine($removed)],
                    ],
                ];
            }

            return response()->json($payload);
        }

        return back()->with('status', 'Item removed from cart.');
    }
}
