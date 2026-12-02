<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\Cart;
use App\Support\PaymentMethods;
use App\Support\Shipping;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * "গাওয়া ঘি" landing page: the client's one-page design — pack cards, why-us,
 * uses, and an order form in the right column that places a Cash-on-Delivery
 * order without leaving the page.
 */
class LandingController extends Controller
{
    private const CATEGORY = 'gawa-ghee';

    public function ghee()
    {
        $packs = $this->packs();

        return view('landing.ghee', [
            'packs' => $packs,
            'areas' => Shipping::areas(),
            'freeThreshold' => Shipping::threshold(),
            'codEnabled' => array_key_exists('cod', PaymentMethods::available()),
            'codNote' => PaymentMethods::config('cod')['note'] ?? null,
        ]);
    }

    /**
     * Place the order from the landing form. The visitor's existing cart is set
     * aside, the chosen pack becomes the cart, and the normal checkout runs (stock,
     * fraud check, Telegram, Pixel/CAPI all included). The old cart is put back
     * afterwards, whatever the outcome.
     */
    public function order(Request $request, Cart $cart, CheckoutController $checkout)
    {
        $packIds = $this->packs()->pluck('id')->all();

        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::in($packIds)],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
            'address' => ['required', 'string', 'max:255'],
            'delivery_area' => ['required', 'in:inside,outside'],
        ], [
            'product_id.required' => 'একটি প্যাক বেছে নিন।',
            'product_id.in' => 'এই প্যাকটি এখন পাওয়া যাচ্ছে না, অন্য প্যাক বেছে নিন।',
            'quantity.*' => 'পরিমাণ ১ থেকে ৫০-এর মধ্যে দিন।',
            'name.required' => 'আপনার নাম লিখুন।',
            'phone.required' => 'আপনার মোবাইল নম্বর লিখুন।',
            'phone.regex' => 'সঠিক ১১ সংখ্যার মোবাইল নম্বর দিন (যেমন: 01700000000)।',
            'address.required' => 'ডেলিভারি ঠিকানা লিখুন।',
            'delivery_area.*' => 'ডেলিভারি এলাকা বেছে নিন।',
        ]);

        if (! array_key_exists('cod', PaymentMethods::available())) {
            return back()->withInput()->with('error', 'এই মুহূর্তে ক্যাশ অন ডেলিভারি বন্ধ আছে। চেকআউট পেজ থেকে অর্ডার করুন।');
        }

        $product = Product::with('variants')->findOrFail($data['product_id']);
        if ($product->available_stock < $data['quantity']) {
            throw ValidationException::withMessages([
                'quantity' => $product->available_stock > 0
                    ? "এই প্যাকের মাত্র {$product->available_stock}টি স্টকে আছে।"
                    : 'দুঃখিত, এই প্যাকটির স্টক শেষ।',
            ]);
        }

        // The checkout decides the delivery charge from the district: "Dhaka" = inside.
        $request->merge([
            'city' => $data['delivery_area'] === 'inside' ? 'Dhaka' : 'ঢাকার বাইরে',
            'payment_method' => 'cod',
            'agree' => '1',
            'delivery_type' => 'standard',
        ]);

        $savedCart = $cart->raw();
        $cart->clear();
        $cart->add($product, (int) $data['quantity']);

        try {
            $response = $checkout->store($request, $cart);
        } catch (ValidationException $e) {
            session(['cart_items' => $savedCart]);

            return back()->withInput()->withErrors($e->errors());
        }

        $placed = $response instanceof RedirectResponse
            && str_contains($response->getTargetUrl(), '/confirmation');

        // Order placed: the checkout emptied the cart — give back what was in it before.
        // Not placed (stock changed, coupon, etc.): restore and show the reason here.
        session(['cart_items' => $savedCart]);

        if (! $placed) {
            $message = session()->pull('error') ?: 'অর্ডারটি সম্পন্ন করা যায়নি, আবার চেষ্টা করুন।';

            return redirect()->route('landing.ghee')->withInput()->with('error', $message)->withFragment('order');
        }

        // The order is saved (Admin → Orders). The shopper stays on this page and
        // sees the thank-you box in place of the form, instead of the checkout's
        // confirmation page.
        $order = Order::with('items')->where('order_number', last(session('placed_orders', [])))->first();

        return redirect()->route('landing.ghee')
            ->with('landing_order', $order ? [
                'number' => $order->order_number,
                'name' => $order->name,
                'phone' => $order->phone,
                'total' => (float) $order->total,
                'items' => $order->items->map(fn ($i) => ['name' => $i->product_name ?? $product->name, 'qty' => (int) $i->quantity])->all(),
            ] : ['number' => null])
            ->withFragment('order');
    }

    private function packs()
    {
        $category = Category::active()->where('slug', self::CATEGORY)->first();

        return Product::with(['images', 'variants:id,product_id,stock,is_active'])
            ->active()
            ->when($category, fn ($q) => $q->inCategories([$category->id]))
            ->orderBy('price')
            ->get();
    }
}
