<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\LandingPage;
use App\Models\Order;
use App\Models\Product;
use App\Services\Cart;
use App\Support\Bangladesh;
use App\Support\PaymentMethods;
use App\Support\Shipping;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Admin-built landing pages (Admin → Landing Pages), served at /{slug}:
 * hero, pack cards, an on-page Cash-on-Delivery order form, why-us points,
 * a picture gallery and FAQs. Orders go into the normal order system.
 */
class LandingController extends Controller
{
    public function show(LandingPage $landingPage)
    {
        // A switched-off page is hidden from shoppers; admins can still preview it.
        abort_unless($landingPage->is_active || auth()->user()?->isStaff(), 404);

        return view('landing.show', [
            'page' => $landingPage,
            'packs' => $landingPage->packs(),
            'areas' => Shipping::areas(),
            'freeThreshold' => Shipping::threshold(),
            'codEnabled' => array_key_exists('cod', PaymentMethods::available()),
            'districts' => Bangladesh::districts(),
            'thanaMap' => Bangladesh::DISTRICTS,
            'faqs' => $landingPage->show_faq ? Faq::active()->ordered()->get() : collect(),
        ]);
    }

    /**
     * Place the order from the landing form. The visitor's existing cart is set
     * aside, the chosen pack becomes the cart, and the normal checkout runs (stock,
     * fraud check, emails, Telegram, Pixel/CAPI all included). The old cart is put
     * back afterwards, whatever the outcome.
     */
    public function order(Request $request, LandingPage $landingPage, Cart $cart, CheckoutController $checkout)
    {
        abort_unless($landingPage->is_active, 404);

        $packIds = $landingPage->packs()->pluck('id')->all();

        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::in($packIds)],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['required', 'string', Rule::in(Bangladesh::districts())],
            'thana' => ['required', 'string', 'max:100'],
            'area' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'product_id.required' => 'একটি প্যাক বেছে নিন।',
            'product_id.in' => 'এই প্যাকটি এখন পাওয়া যাচ্ছে না, অন্য প্যাক বেছে নিন।',
            'quantity.*' => 'পরিমাণ ১ থেকে ৫০-এর মধ্যে দিন।',
            'name.required' => 'আপনার নাম লিখুন।',
            'phone.required' => 'আপনার মোবাইল নম্বর লিখুন।',
            'phone.regex' => 'সঠিক ১১ সংখ্যার মোবাইল নম্বর দিন (যেমন: 01700000000)।',
            'email.email' => 'সঠিক ইমেইল ঠিকানা দিন, অথবা ঘরটা খালি রাখুন।',
            'city.*' => 'জেলা বেছে নিন।',
            'thana.*' => 'থানা/উপজেলা বেছে নিন।',
            'area.required' => 'এলাকার নাম লিখুন।',
            'address.required' => 'সম্পূর্ণ ঠিকানা লিখুন।',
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

        $request->merge([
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

            return redirect()->route('landing.show', $landingPage)->withInput()->with('error', $message)->withFragment('order');
        }

        // The order is saved (Admin → Orders). The shopper stays on this page and
        // sees the thank-you box in place of the form.
        $order = Order::with('items')->where('order_number', last(session('placed_orders', [])))->first();

        return redirect()->route('landing.show', $landingPage)
            ->with('landing_order', $order ? [
                'number' => $order->order_number,
                'name' => $order->name,
                'phone' => $order->phone,
                'email' => $order->email,
                'total' => (float) $order->total,
                'items' => $order->items->map(fn ($i) => ['name' => $i->product_name ?? $product->name, 'qty' => (int) $i->quantity])->all(),
            ] : ['number' => null])
            ->withFragment('order');
    }
}
