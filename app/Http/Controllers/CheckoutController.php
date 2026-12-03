<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Cart;
use App\Services\CouponService;
use App\Services\FacebookCapiService;
use App\Services\Ga4MeasurementProtocol;
use App\Services\PipraPayService;
use App\Services\TelegramNotifier;
use App\Support\PaymentMethods;
use App\Support\Shipping;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(
        private Ga4MeasurementProtocol $ga4,
        private FacebookCapiService $capi,
        private TelegramNotifier $telegram,
        private CouponService $coupons,
    ) {
    }

    public function index(Cart $cart)
    {
        $items = $cart->items();
        $dropped = $cart->pullDroppedMessage();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', $dropped);
        }

        if ($dropped) {
            session()->now('error', trim(session('error').' '.$dropped));
        }

        $subtotal = $cart->subtotal();
        // A coupon the cart no longer qualifies for (e.g. below its minimum) is taken off.
        [$coupon, $couponNotice] = $this->couponFor($subtotal);
        // Mirror the district → area rule used on submit, so the summary opens with the right rate.
        $city = old('city', auth()->user()->city ?? '');
        $area = $city ? (strcasecmp(trim($city), 'Dhaka') === 0 ? 'inside' : 'outside') : Shipping::DEFAULT_AREA;
        $discount = $this->coupons->discount($subtotal);
        $shippingFee = Shipping::fee($area, $subtotal, $this->coupons->givesFreeShipping($subtotal));
        $total = max(0, $subtotal - $discount) + $shippingFee;

        return view('checkout', [
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon' => $coupon,
            'couponNotice' => $couponNotice,
            'pipraPayEnabled' => app(PipraPayService::class)->isEnabled(),
            'paymentMethods' => PaymentMethods::available(),
            'payAmountMode' => PaymentMethods::amountMode(),
            'shippingFee' => $shippingFee,
            'total' => $total,
            'area' => $area,
            'areas' => Shipping::areas(),
            'freeThreshold' => Shipping::threshold(),
            'sameDay' => Shipping::sameDay(),
            'deliveryType' => Shipping::normaliseType(old('delivery_type')),
        ]);
    }

    /** Apply a coupon code from the checkout page. */
    public function applyCoupon(Request $request, Cart $cart)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:50']]);

        [$ok, $message] = $this->coupons->apply($data['code'], $cart->subtotal());

        if ($request->wantsJson()) {
            return response()->json($this->couponJsonPayload($ok, $message, $cart));
        }

        return back()->with($ok ? 'status' : 'error', $message);
    }

    public function removeCoupon(Request $request, Cart $cart)
    {
        $this->coupons->clear();

        if ($request->wantsJson()) {
            return response()->json($this->couponJsonPayload(true, 'Coupon removed.', $cart));
        }

        return back()->with('status', 'Coupon removed.');
    }

    /** Build a JSON payload with coupon state + recalculated totals for AJAX coupon actions. */
    private function couponJsonPayload(bool $ok, string $message, Cart $cart): array
    {
        $subtotal = $cart->subtotal();
        $coupon = $this->coupons->coupon();
        $discount = $this->coupons->discount($subtotal);
        $city = request('city', auth()->user()->city ?? '');
        $area = $city ? (strcasecmp(trim($city), 'Dhaka') === 0 ? 'inside' : 'outside') : Shipping::DEFAULT_AREA;
        $shippingFee = Shipping::fee($area, $subtotal, $this->coupons->givesFreeShipping($subtotal));
        $total = max(0, $subtotal - $discount) + $shippingFee;

        return [
            'ok'       => $ok,
            'message'  => $message,
            'coupon'   => $coupon ? [
                'code'  => $coupon->code,
                'label' => $coupon->label,
            ] : null,
            'subtotal'     => round($subtotal),
            'discount'     => round($discount),
            'shippingFee'  => round($shippingFee),
            'total'        => round($total),
            'freeShipping' => $shippingFee <= 0,
            'freeThreshold' => Shipping::threshold(),
        ];
    }

    /**
     * The applied coupon when it still applies to this subtotal. Otherwise it is
     * taken off the session and [null, reason] is returned so the shopper is told.
     */
    private function couponFor(float $subtotal): array
    {
        $code = $this->coupons->code();
        $coupon = $this->coupons->coupon();

        if (! $coupon) {
            return [null, $code ? "Coupon {$code} was removed: this coupon is no longer valid." : null];
        }

        if ($reason = $coupon->reasonUnusableFor($subtotal)) {
            $this->coupons->clear();

            return [null, "Coupon {$coupon->code} was removed: {$reason}"];
        }

        return [$coupon, null];
    }

    public function store(Request $request, Cart $cart)
    {
        $items = $cart->items();
        $dropped = $cart->pullDroppedMessage();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', $dropped);
        }

        // Something left the cart (product hidden, variant removed): show the new cart first.
        if ($dropped) {
            return redirect()->route('checkout.index')->withInput()->with('error', $dropped);
        }

        // Only the methods switched on (and set up) in Admin → Settings → Payment Methods.
        $availableMethods = array_keys(PaymentMethods::available());
        $isManual = PaymentMethods::isManual($request->input('payment_method'));
        // Rocket wallet numbers carry one extra check digit.
        $senderPattern = $request->input('payment_method') === 'rocket'
            ? '/^(?:\+?88)?01[3-9]\d{8}\d?$/'
            : '/^(?:\+?88)?01[3-9]\d{8}$/';

        // People paste "TrxID: 8N7A 6D5C4B" — keep just the letters and digits.
        if ($request->filled('transaction_id')) {
            $request->merge(['transaction_id' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', preg_replace('/^\s*trx\s*id\s*[:#-]?/i', '', (string) $request->input('transaction_id'))))]);
        }
        if ($request->filled('sender_number')) {
            $request->merge(['sender_number' => preg_replace('/[\s-]+/', '', (string) $request->input('sender_number'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'thana' => ['required', 'string', 'max:100'],
            'area' => ['required', 'string', 'max:150'],
            'delivery_area' => ['nullable', 'in:inside,outside'],
            'delivery_type' => ['nullable', 'in:standard,same_day'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::in($availableMethods)],
            'sender_number' => $isManual ? ['required', 'string', 'regex:'.$senderPattern] : ['nullable'],
            'transaction_id' => $isManual
                ? ['required', 'string', 'regex:/^[A-Z0-9]{8,12}$/', function ($attribute, $value, $fail) use ($request) {
                    $used = Payment::where('gateway', $request->input('payment_method'))
                        ->where('transaction_id', $value)
                        ->whereIn('status', ['pending', 'completed'])
                        ->exists();
                    if ($used) {
                        $fail('This Transaction ID has already been used for another order. Please check it and try again.');
                    }
                }]
                : ['nullable'],
            'agree' => ['accepted'],
            'ga_client_id' => ['nullable', 'string', 'max:64'],
            'ga_session_id' => ['nullable', 'string', 'max:64'],
        ], [
            'name.required' => 'Please provide your full name.',
            'phone.required' => 'Please provide your 11-digit mobile number.',
            'phone.regex' => 'Phone number must be a valid 11-digit Bangladeshi mobile number (e.g. 01700000000).',
            'address.required' => 'Please enter your delivery address.',
            'city.required' => 'Please select your delivery district.',
            'thana.required' => 'Please select your thana / upazila.',
            'area.required' => 'Please enter your area (e.g. Mirpur 10).',
            'payment_method.in' => 'This payment method is not available right now. Please choose another one.',
            'sender_number.required' => 'Please enter the number you sent the money from.',
            'sender_number.regex' => 'Sender number must be a valid Bangladeshi mobile number (e.g. 01700000000).',
            'transaction_id.required' => 'Please enter the Transaction ID (TrxID) from your payment SMS.',
            'transaction_id.regex' => 'Transaction ID must be 8 to 12 letters or numbers (e.g. 8N7A6D5C4B).',
            'agree.accepted' => 'Please accept the Terms and Conditions to place your order.',
        ]);

        // The district decides the rate — derived server-side so a disabled or
        // tampered-with hidden field can never change the delivery charge.
        $data['delivery_area'] = strcasecmp(trim($data['city']), 'Dhaka') === 0 ? 'inside' : 'outside';
        $data['delivery_type'] = Shipping::normaliseType($data['delivery_type'] ?? null);

        $subtotal = $cart->subtotal();

        // The coupon stopped applying since the page was shown: show the new total first.
        [$coupon, $couponNotice] = $this->couponFor($subtotal);
        if ($couponNotice) {
            return redirect()->route('checkout.index')->withInput()->with('error', $couponNotice);
        }

        $discount = $this->coupons->discount($subtotal);
        $freeShippingCoupon = $this->coupons->givesFreeShipping($subtotal);
        $shippingFee = Shipping::feeFor($data['delivery_type'], $data['delivery_area'], $subtotal, $freeShippingCoupon);
        $total = max(0, $subtotal - $discount) + $shippingFee;

        // Only a coupon that actually gives something is recorded and uses up a redemption.
        $coupon = $coupon && ($discount > 0 || $freeShippingCoupon) ? $coupon : null;

        [$order, $taken] = DB::transaction(function () use ($data, $items, $subtotal, $discount, $coupon, $shippingFee, $total) {
            // Re-check stock inside the transaction, per product / variant across all cart lines.
            $taken = ['variants' => [], 'products' => []];
            foreach ($items->groupBy(fn ($item) => $item->product->id.'_'.($item->variant_id ?? 0)) as $lines) {
                $line = $lines->first();
                $qty = (int) $lines->sum('quantity');
                $productId = $line->product->id;
                $productStock = (int) Product::whereKey($productId)->lockForUpdate()->value('stock');

                if ($line->variant_id) {
                    $stock = (int) ProductVariant::whereKey($line->variant_id)->lockForUpdate()->value('stock');
                    $label = $line->product->name.' ('.implode(' / ', (array) $line->options).')';
                } else {
                    $stock = $productStock;
                    $label = $line->product->name;
                }

                if ($qty > $stock) {
                    throw ValidationException::withMessages(['quantity' => "Only {$stock} units of {$label} are available."]);
                }

                if ($line->variant_id) {
                    ProductVariant::whereKey($line->variant_id)->decrement('stock', $qty);
                    $taken['variants'][$line->variant_id] = $qty;
                }

                // products.stock is the overall total; for variant products it never goes below zero.
                $productQty = $line->variant_id
                    ? min($qty, max(0, $productStock - ($taken['products'][$productId] ?? 0)))
                    : $qty;
                if ($productQty > 0) {
                    Product::whereKey($productId)->decrement('stock', $productQty);
                    $taken['products'][$productId] = ($taken['products'][$productId] ?? 0) + $productQty;
                }
            }

            // Combo offers: their items come off the shelf too (checked after any separately
            // bought units of the same products were taken above).
            $comboQtys = [];
            foreach ($items as $item) {
                if ($item->product->is_combo) {
                    $comboQtys[$item->product->id] = ($comboQtys[$item->product->id] ?? 0) + (int) $item->quantity;
                }
            }
            foreach (\App\Support\ComboStock::itemsFor($comboQtys) as $itemId => $qty) {
                $part = Product::whereKey($itemId)->lockForUpdate()->first(['id', 'name', 'stock']);
                if (! $part || $qty > (int) $part->stock) {
                    throw ValidationException::withMessages(['quantity' => 'Not enough stock of '.($part->name ?? 'a combo item').' for this combo offer.']);
                }
                Product::whereKey($itemId)->decrement('stock', $qty);
                $taken['products'][$itemId] = ($taken['products'][$itemId] ?? 0) + $qty;
            }

            // Count the coupon use, but never past its usage limit (two shoppers at once).
            if ($coupon) {
                $claimed = Coupon::whereKey($coupon->id)
                    ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'))
                    ->increment('used_count');

                if (! $claimed) {
                    throw ValidationException::withMessages(['coupon' => "Coupon {$coupon->code} has just run out. Please remove it and place your order again."]);
                }
            }

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => auth()->user()?->id, // not auth()->id(): that falls back to a stale session id of a deleted account
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'city' => $data['city'],
                'thana' => $data['thana'] ?? null,
                'area' => $data['area'] ?? null,
                'delivery_area' => $data['delivery_area'],
                'delivery_type' => $data['delivery_type'],
                'notes' => $data['notes'] ?? null,
                'subtotal' => $subtotal,
                'coupon_code' => $coupon?->code,
                'discount' => $discount,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'payment_status' => 'unpaid',
                'status' => 'pending',
                'ga_client_id' => $data['ga_client_id'] ?? null,
                'ga_session_id' => $data['ga_session_id'] ?? null,
            ]);

            foreach ($items as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product->id,
                    'product_name' => $item->product->name,
                    'options' => $item->options ?: null,
                    'price' => $item->price,
                    'quantity' => $item->quantity,
                    'subtotal' => $item->subtotal,
                ]);
            }

            // bKash / Nagad / Rocket: record the customer's send-money claim for the shop to verify.
            if (PaymentMethods::isManual($order->payment_method)) {
                $wallet = PaymentMethods::config($order->payment_method);
                Payment::create([
                    'order_id' => $order->id,
                    'gateway' => $order->payment_method,
                    'transaction_id' => $data['transaction_id'],
                    'amount' => PaymentMethods::amountToPay((float) $total, (float) $shippingFee),
                    'status' => 'pending',
                    'raw_response' => [
                        'sender_number' => $data['sender_number'],
                        'amount_mode' => PaymentMethods::amountToPay((float) $total, (float) $shippingFee) < (float) $total ? 'delivery' : 'full',
                        'account_number' => $wallet['number'],
                        'account_type' => $wallet['type'],
                        'submitted_at' => now()->toIso8601String(),
                    ],
                ]);
            }

            return [$order, $taken];
        });

        // Online payment: hand over to the gateway before anything else. If the payment
        // can't even be started, the order is cancelled, its stock and coupon use are
        // given back, and the shopper stays on the checkout with the cart intact.
        if ($order->payment_method === 'piprapay') {
            $paymentRedirect = $this->startPipraPayPayment($order);

            if (! $paymentRedirect) {
                $this->cancelUnstartedOrder($order, $taken, $coupon);

                return redirect()->route('checkout.index')->withInput()
                    ->with('error', 'We could not start the online payment right now, so your order was not placed. Please try again or choose Cash on Delivery.');
            }
        }

        $cart->clear();
        $this->coupons->clear();
        session()->forget('delivery_area');

        // Close this shopper's incomplete-order record (recovered, or removed if it was never abandoned).
        rescue(fn () => \App\Models\AbandonedCheckout::resolveForOrder(
            $order,
            $request->session()->getId(),
            $request->session()->pull('abandoned_checkout_id')
        ), report: true);

        // Ping the shop owner's Telegram as soon as the order lands.
        $this->telegram->orderPlaced($order);

        // This browser placed the order, so it may open its confirmation / payment pages.
        $request->session()->push('placed_orders', $order->order_number);

        if ($order->payment_method === 'piprapay') {
            return $paymentRedirect;
        }

        // COD and bKash / Nagad / Rocket (placed, payment verified by the shop later): the order is confirmed the moment it's placed → track purchase server-side.
        $this->ga4->purchase($order);
        $this->capi->sendPurchase($order);

        return redirect()->route('checkout.confirmation', $order);
    }

    public function pay(Order $order)
    {
        if (! $this->canView($order)) {
            return $this->toTracking($order);
        }

        abort_if(! app(PipraPayService::class)->isEnabled() || $order->payment_method !== 'piprapay' || $order->payment_status === 'paid' || $order->status === 'cancelled', 404);

        return $this->startPipraPayPayment($order)
            ?? redirect()->route('checkout.confirmation', $order)
                ->with('error', 'Online payment is not available right now. Please try again in a few minutes or contact us.');
    }

    public function callback(Request $request, Order $order, PipraPayService $pipraPay)
    {
        $ppId = $request->query('pp_id');
        $redirect = redirect()->route('checkout.confirmation', $order);

        if (! is_string($ppId) || $ppId === '' || ! $pipraPay->isConfigured()) {
            return $redirect;
        }

        return match ($this->verifyAndUpdate($order, $ppId, $pipraPay)) {
            true => $redirect->with('status', 'Payment received. Thank you!'),
            false => $redirect->with('error', 'Your payment was not completed. You can retry the payment below.'),
            null => $redirect->with('status', 'We could not verify your payment yet. If you have paid, it will show here shortly, so there is no need to pay again.'),
        };
    }

    public function cancel(Order $order)
    {
        return redirect()->route('checkout.confirmation', $order)->with('status', 'Payment was cancelled. You can retry payment below.');
    }

    public function webhook(Request $request, PipraPayService $pipraPay)
    {
        $ppId = $request->input('pp_id');

        if (! is_string($ppId) || $ppId === '') {
            return response()->json(['status' => false], 400);
        }

        $payment = $pipraPay->isConfigured() ? Payment::where('pp_id', $ppId)->first() : null;

        if ($payment) {
            $this->verifyAndUpdate($payment->order, $ppId, $pipraPay);
        }

        return response()->json(['status' => true]);
    }

    public function confirmation(Order $order)
    {
        // The page shows the customer's name, address and contact details: only the
        // browser that placed the order, its signed-in owner or shop staff may see it.
        if (! $this->canView($order)) {
            return $this->toTracking($order);
        }

        $order->load('items', 'payments');
        $pipraPayEnabled = app(PipraPayService::class)->isEnabled();

        return view('checkout-confirmation', compact('order', 'pipraPayEnabled'));
    }

    /** Redirect to the PipraPay payment page, or null when the payment could not be started. */
    private function startPipraPayPayment(Order $order): ?\Illuminate\Http\RedirectResponse
    {
        $pipraPay = app(PipraPayService::class);

        if (! $pipraPay->isConfigured()) {
            return null;
        }

        $response = $pipraPay->createCharge([
            'full_name' => $order->name,
            'email_address' => $order->email ?: 'no-email@example.com',
            'mobile_number' => $order->phone,
            'amount' => $order->total,
            'metadata' => ['order_number' => $order->order_number],
            'return_url' => route('checkout.callback', $order),
            'webhook_url' => route('checkout.webhook'),
        ]);

        if (empty($response['pp_url']) || empty($response['pp_id'])) {
            Log::warning('PipraPay createCharge failed', ['order' => $order->order_number, 'response' => $response]);

            return null;
        }

        Payment::create([
            'order_id' => $order->id,
            'gateway' => 'piprapay',
            'pp_id' => $response['pp_id'],
            'amount' => $order->total,
            'status' => 'pending',
            'raw_response' => $response,
        ]);

        return redirect()->away($response['pp_url']);
    }

    /** Undo an online-payment order whose payment never started: stock and coupon use go back. */
    private function cancelUnstartedOrder(Order $order, array $taken, ?Coupon $coupon): void
    {
        DB::transaction(function () use ($order, $taken, $coupon) {
            foreach ($taken['variants'] as $variantId => $qty) {
                ProductVariant::whereKey($variantId)->increment('stock', $qty);
            }
            foreach ($taken['products'] as $productId => $qty) {
                Product::whereKey($productId)->increment('stock', $qty);
            }
            if ($coupon) {
                Coupon::whereKey($coupon->id)->where('used_count', '>', 0)->decrement('used_count');
            }

            $order->update([
                'status' => 'cancelled',
                'notes' => trim(($order->notes ? $order->notes."\n" : '').'[Auto-cancelled: online payment could not be started]'),
            ]);
        });
    }

    /** true = paid, false = not paid, null = the gateway could not be reached (nothing changed). */
    private function verifyAndUpdate(Order $order, string $ppId, PipraPayService $pipraPay): ?bool
    {
        $result = $pipraPay->verifyPayment($ppId);

        if (! empty($result['unreachable'])) {
            return null;
        }

        $isCompleted = ($result['status'] ?? null) === 'completed';

        $payment = Payment::where('order_id', $order->id)->where('pp_id', $ppId)->first();

        if ($payment) {
            $payment->update([
                'transaction_id' => $result['transaction_id'] ?? null,
                'status' => $isCompleted ? 'completed' : 'failed',
                'raw_response' => $result,
            ]);
        }

        if ($isCompleted) {
            $order->update(['payment_status' => 'paid', 'status' => 'processing']);

            // Online payment confirmed → track purchase (guarded against double-send
            // when both the callback and the webhook fire for the same order).
            $this->ga4->purchase($order->fresh());
            $this->capi->sendPurchase($order->fresh());
        }

        return $isCompleted;
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'SF'.now()->format('ymd').strtoupper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    private function canView(Order $order): bool
    {
        $user = auth()->user();

        return in_array($order->order_number, (array) session('placed_orders', []), true)
            || ($user && $order->user_id && $user->id === $order->user_id)
            || ($user && $user->isStaff());
    }

    private function toTracking(Order $order)
    {
        return redirect()->route('track', ['order_number' => $order->order_number])
            ->with('status', 'Enter the phone number you ordered with to see this order.');
    }
}
