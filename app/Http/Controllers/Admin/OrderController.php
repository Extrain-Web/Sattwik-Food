<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SiteSetting;
use App\Services\TelegramNotifier;
use App\Support\Bangladesh;
use App\Support\Csv;
use App\Support\Shipping;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public const STATUSES = ['pending', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'];

    public function index(Request $request)
    {
        $orders = $this->filtered($request)
            ->with('items', 'payments')
            ->paginate(min(100, max(10, (int) $request->query('per_page', 20) ?: 20)))
            ->withQueryString();

        $counts = [
            'all' => Order::count(),
            'pending' => Order::where('status', 'pending')->count(),
            'processing' => Order::where('status', 'processing')->count(),
            'unpaid' => Order::where('payment_status', 'unpaid')->count(),
        ];

        // Revenue for the current filter, so the admin sees what the view is worth.
        $filteredTotal = (clone $this->filtered($request))->sum('total');

        return view('admin.orders.index', compact('orders', 'counts', 'filteredTotal'));
    }

    public function show(Order $order)
    {
        $order->load('items.product', 'payments');

        return view('admin.orders.show', compact('order'));
    }

    public function edit(Order $order)
    {
        $order->load('items.product.variants');

        // Products already on this order stay selectable even if since deactivated.
        $onOrder = $order->items->pluck('product_id')->filter()->all();

        return view('admin.orders.edit', [
            'order' => $order,
            // [item id => variant id] the line was ordered as (matched by its saved options).
            'itemVariants' => $order->items->mapWithKeys(fn ($item) => [$item->id => $this->variantFor($item)?->id])->all(),
            'products' => Product::with('category', 'variants')
                ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $onOrder))
                ->orderBy('name')
                ->get(),
            'districts' => Bangladesh::districts(),
            'areas' => Shipping::areas(),
            'freeThreshold' => Shipping::threshold(),
        ]);
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'thana' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['required', 'in:cod,piprapay,manual,bkash,nagad,rocket'],
            'payment_status' => ['required', 'in:unpaid,paid,refunded'],
            'status' => ['required', 'in:'.implode(',', self::STATUSES)],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'shipping_fee' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.product_id' => ['nullable', 'integer'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.options' => ['nullable', 'array'],
            'items.*.options.*' => ['nullable', 'string', 'max:100'],
        ]);

        $order->load('items.product.variants');
        $lines = $this->resolveEditLines($order, $data['items']);

        $subtotal = collect($lines)->sum(fn ($line) => $line['price'] * $line['quantity']);

        $discount = min((float) ($data['discount'] ?? 0), $subtotal);
        $shippingFee = (float) ($data['shipping_fee'] ?? Shipping::fee(Bangladesh::areaFor($data['city']), $subtotal));
        $total = max(0, $subtotal - $discount) + $shippingFee;

        DB::transaction(function () use ($request, $order, $data, $lines, $subtotal, $discount, $shippingFee, $total) {
            // Stock: move from what this order held before to what it holds now.
            // Throws a validation error (and rolls back) when there isn't enough.
            $this->applyStockChange(
                Order::releasesStock($order->status) ? [] : $this->reservedBy($order->items),
                Order::releasesStock($data['status']) ? [] : $this->reservedBy($lines),
            );

            $keptIds = collect($lines)->pluck('item_id')->filter()->all();
            $order->items()->whereNotIn('id', $keptIds)->delete();

            foreach ($lines as $line) {
                $attributes = [
                    'product_id' => $line['product_id'],
                    'product_name' => $line['name'],
                    'options' => $line['options'] ?: null,
                    'price' => $line['price'],
                    'quantity' => $line['quantity'],
                    'subtotal' => $line['price'] * $line['quantity'],
                ];

                if ($line['item_id']) {
                    $order->items->firstWhere('id', $line['item_id'])->update($attributes);
                } else {
                    $order->items()->create($attributes);
                }
            }

            $order->update([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'city' => $data['city'],
                'thana' => $data['thana'] ?? null,
                'area' => $data['area'] ?? null,
                'delivery_area' => Bangladesh::areaFor($data['city']),
                'notes' => $data['notes'] ?? null,
                // The edit form always posts the field, so an empty box clears the note.
                'admin_note' => $request->has('admin_note') ? ($data['admin_note'] ?? null) : $order->admin_note,
                'subtotal' => $subtotal,
                'discount' => $discount,
                // A hand-changed discount is no longer the coupon's discount.
                'coupon_code' => round($discount, 2) === round((float) $order->discount, 2) ? $order->coupon_code : null,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'payment_status' => $data['payment_status'],
                'status' => $data['status'],
            ]);
        });

        return redirect()->route('admin.orders.show', $order)->with('status', 'Order updated successfully.');
    }

    /**
     * Turn the posted edit lines into [item_id, product_id, variant_id, name, price, options, quantity].
     * An existing line keeps its stored name, price and options unless its product or
     * variant is changed; a line whose product was deleted can still be kept (by item id).
     */
    private function resolveEditLines(Order $order, array $posted): array
    {
        $productIds = collect($posted)->pluck('product_id')->filter()->map(fn ($id) => (int) $id)->unique();
        $products = Product::with('variants')->findMany($productIds)->keyBy('id');
        $onOrder = $order->items->pluck('product_id')->filter()->all();

        $lines = [];
        $errors = [];
        $seen = [];

        foreach (array_values($posted) as $i => $line) {
            $item = filled($line['id'] ?? null) ? $order->items->firstWhere('id', (int) $line['id']) : null;

            if (filled($line['id'] ?? null) && (! $item || isset($seen[$item->id]))) {
                $errors["items.$i.id"] = 'Line '.($i + 1).' does not belong to this order.';

                continue;
            }

            if ($item) {
                $seen[$item->id] = true;
            }

            $productId = filled($line['product_id'] ?? null) ? (int) $line['product_id'] : $item?->product_id;
            $quantity = (int) $line['quantity'];

            $originalVariantId = $item ? $this->variantFor($item)?->id : null;
            $postedVariantId = filled($line['variant_id'] ?? null) ? (int) $line['variant_id'] : null;

            // Unchanged existing line (its product may since be inactive or deleted, its
            // variant inactive): same product and no other variant picked.
            if ($item && $productId === $item->product_id && ($postedVariantId === null || $postedVariantId === $originalVariantId)) {
                $lines[] = [
                    'item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'variant_id' => $originalVariantId,
                    'name' => $item->product_name,
                    'price' => (float) $item->price,
                    'options' => $item->options,
                    'quantity' => $quantity,
                ];

                continue;
            }

            $product = $productId ? ($products[$productId] ?? null) : null;

            if (! $product || (! $product->is_active && ! in_array($product->id, $onOrder))) {
                $errors["items.$i.product_id"] = 'Select an available product for line '.($i + 1).'.';

                continue;
            }

            [$variant, $variantError] = $this->chooseVariant($product, $postedVariantId);

            if ($variantError) {
                $errors["items.$i.variant_id"] = $variantError.' (line '.($i + 1).')';

                continue;
            }

            $lines[] = [
                'item_id' => $item?->id,
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'name' => $product->name,
                'price' => $this->unitPrice($product, $variant),
                'options' => $variant
                    ? ($variant->attributes ?: null)
                    : (array_filter($line['options'] ?? [], 'filled') ?: null),
                'quantity' => $quantity,
            ];
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $lines;
    }

    public function destroy(Order $order)
    {
        $orderNumber = $order->order_number;

        DB::transaction(function () use ($order) {
            // Restore inventory stock if order was not cancelled
            if (! Order::releasesStock($order->status)) {
                $this->adjustStock($order, 1);
            }

            // Remove order items
            $order->items()->delete();

            // Remove payments
            $order->payments()->delete();

            // Delete the order
            $order->delete();
        });

        return redirect()->route('admin.orders.index')->with('status', "Order #{$orderNumber} deleted successfully.");
    }

    /** Printable invoice (browser print → PDF), with the shop logo and full details. */
    public function invoice(Order $order)
    {
        $order->load('items.product');

        return view('admin.orders.invoice', [
            'order' => $order,
            'settings' => SiteSetting::getAll(),
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', self::STATUSES)],
        ]);

        try {
            $this->changeStatus($order, $data['status']);
        } catch (ValidationException $e) {
            return back()->with('error', 'Status not changed: '.implode(' ', $e->validator->errors()->all()));
        }

        return back()->with('status', 'Order status updated.');
    }

    /**
     * Move an order to a new status with its stock following along: cancelling or
     * marking it returned gives the stock back, reversing that takes it again (if there
     * is enough — otherwise a ValidationException and nothing changes). Also used by
     * the Fraud Checker (reject) and the Steadfast sync (returned parcels).
     */
    public function changeStatus(Order $order, string $status, array $extra = []): void
    {
        $wasReleased = Order::releasesStock($order->status);
        $nowReleased = Order::releasesStock($status);

        DB::transaction(function () use ($order, $status, $extra, $wasReleased, $nowReleased) {
            if (! $wasReleased && $nowReleased) {
                $this->adjustStock($order, 1);
            } elseif ($wasReleased && ! $nowReleased) {
                $this->applyStockChange([], $this->reservedBy($order->items()->with('product.variants')->get()));
            }

            $order->forceFill(['status' => $status] + $extra)->save();
        });
    }

    /** Courier / tracking number / internal note — none of it is shown to the customer. */
    public function updateTracking(Request $request, Order $order)
    {
        $data = $request->validate([
            'courier_name' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $order->update($data);

        return back()->with('status', 'Tracking details saved.');
    }

    /** Mark an order paid/unpaid by hand (bank transfer, cash collected, etc.). */
    public function updatePayment(Request $request, Order $order)
    {
        $data = $request->validate([
            'payment_status' => ['required', 'in:unpaid,paid,refunded'],
        ]);

        $order->update($data);

        return back()->with('status', 'Payment status updated.');
    }

    /**
     * bKash / Nagad / Rocket: the shop checked the Transaction ID in its own app.
     * Approve marks the send-money record completed (and the order paid when the full
     * amount was sent; an advance leaves the rest as cash on delivery). Reject marks it
     * rejected and leaves the order unpaid.
     */
    public function verifyManualPayment(Request $request, Order $order)
    {
        $data = $request->validate(['action' => ['required', 'in:approve,reject']]);

        $payment = $order->manualPayment();
        abort_unless($payment, 404);

        $raw = (array) $payment->raw_response;
        $raw[$data['action'] === 'approve' ? 'verified_at' : 'rejected_at'] = now()->toIso8601String();
        $raw['verified_by'] = $request->user()?->email;

        DB::transaction(function () use ($data, $order, $payment, $raw) {
            if ($data['action'] === 'approve') {
                $payment->update(['status' => 'completed', 'raw_response' => $raw]);

                if ((float) $payment->amount >= (float) $order->total) {
                    $order->update(['payment_status' => 'paid']);
                }
            } else {
                $payment->update(['status' => 'rejected', 'raw_response' => $raw]);

                if ($order->payment_status === 'paid') {
                    $order->update(['payment_status' => 'unpaid']);
                }
            }
        });

        $label = \App\Support\PaymentMethods::label($order->payment_method);

        return back()->with('status', $data['action'] === 'approve'
            ? "{$label} payment (TrxID {$payment->transaction_id}) marked as received."
            : "{$label} payment (TrxID {$payment->transaction_id}) rejected. The order stays unpaid.");
    }

    // ---------------------------------------------------------------- manual order

    public function create()
    {
        return view('admin.orders.create', [
            'products' => Product::with('category', 'variants')->active()->orderBy('name')->get(),
            'districts' => Bangladesh::districts(),
            'areas' => Shipping::areas(),
            'freeThreshold' => Shipping::threshold(),
        ]);
    }

    public function store(Request $request, TelegramNotifier $telegram)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'thana' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:cod,piprapay,manual,bkash,nagad,rocket'],
            'payment_status' => ['required', 'in:unpaid,paid'],
            'status' => ['required', 'in:'.implode(',', self::STATUSES)],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'shipping_fee' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.options' => ['nullable', 'array'],
            'items.*.options.*' => ['nullable', 'string', 'max:100'],
        ]);

        $products = Product::with('variants')->findMany(collect($data['items'])->pluck('product_id'))->keyBy('id');

        // A product with variants is ordered as one of its active variants, at that
        // variant's price and with its attributes as the options (as the shop does).
        $lines = [];
        $errors = [];
        foreach (array_values($data['items']) as $i => $line) {
            $product = $products[(int) $line['product_id']];
            $options = array_filter($line['options'] ?? [], 'filled');
            [$variant, $variantError] = $this->chooseVariant($product, $line['variant_id'] ?? null, $options);

            if ($variantError) {
                $errors["items.$i.variant_id"] = $variantError.' (line '.($i + 1).')';

                continue;
            }

            $lines[] = [
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'name' => $product->name,
                'price' => $this->unitPrice($product, $variant),
                'options' => $variant ? ($variant->attributes ?: null) : ($options ?: null),
                'quantity' => (int) $line['quantity'],
            ];
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $subtotal = collect($lines)->sum(fn ($line) => $line['price'] * $line['quantity']);

        $discount = min((float) ($data['discount'] ?? 0), $subtotal);
        $shippingFee = (float) ($data['shipping_fee'] ?? Shipping::fee(Bangladesh::areaFor($data['city']), $subtotal));
        $total = $subtotal - $discount + $shippingFee;

        $order = DB::transaction(function () use ($data, $lines, $subtotal, $discount, $shippingFee, $total) {
            // An order created as cancelled holds no stock; otherwise refuse to oversell.
            if (! Order::releasesStock($data['status'])) {
                $this->applyStockChange([], $this->reservedBy($lines));
            }

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'city' => $data['city'],
                'thana' => $data['thana'] ?? null,
                'area' => $data['area'] ?? null,
                'delivery_area' => Bangladesh::areaFor($data['city']),
                'notes' => $data['notes'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'payment_status' => $data['payment_status'],
                'status' => $data['status'],
            ]);

            foreach ($lines as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'product_name' => $line['name'],
                    'options' => $line['options'],
                    'price' => $line['price'],
                    'quantity' => $line['quantity'],
                    'subtotal' => $line['price'] * $line['quantity'],
                ]);
            }

            return $order;
        });

        $telegram->orderPlaced($order, placedByAdmin: true);

        // Created from Admin → Incomplete Orders → "Create order": mark that lead recovered.
        if ($request->filled('abandoned_checkout_id')) {
            \App\Models\AbandonedCheckout::resolveForOrder($order, null, (int) $request->input('abandoned_checkout_id'), viaAdmin: true);
        }

        return redirect()->route('admin.orders.show', $order)->with('status', 'Order created successfully.');
    }

    // ---------------------------------------------------------------- export

    public function export(Request $request)
    {
        $orders = $this->filtered($request)->with('items')->get();

        $rows = $orders->map(fn (Order $o) => [
            $o->order_number,
            $o->created_at?->format('Y-m-d H:i'),
            $o->name,
            $o->phone,
            $o->email,
            $o->address,
            $o->thana,
            $o->city,
            $o->delivery_area,
            $o->items->map(fn ($i) => $i->product_name.' x'.$i->quantity)->implode(' | '),
            $o->items->sum('quantity'),
            $o->subtotal,
            $o->discount,
            $o->coupon_code,
            $o->shipping_fee,
            $o->total,
            $o->payment_method,
            $o->payment_status,
            $o->status,
            $o->notes,
        ]);

        return Csv::download(
            'orders-'.now()->format('Y-m-d'),
            ['Order #', 'Date', 'Customer', 'Phone', 'Email', 'Address', 'Thana', 'District', 'Area', 'Items', 'Total Qty', 'Subtotal', 'Discount', 'Coupon', 'Shipping', 'Total', 'Payment Method', 'Payment Status', 'Status', 'Notes'],
            $rows,
        );
    }

    // ---------------------------------------------------------------- helpers

    /** Shared filter pipeline used by the list, the totals and the export. */
    private function filtered(Request $request)
    {
        // Only plain string query values count; ?search[]=x and the like are ignored.
        $param = fn (string $key) => is_string($v = $request->query($key)) ? trim($v) : '';
        $sort = $param('sort');

        return Order::query()
            ->when($param('search'), fn ($q, $s) => $q->where(function ($sub) use ($s) {
                $sub->where('order_number', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            }))
            ->when($param('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($param('payment_status'), fn ($q, $ps) => $q->where('payment_status', $ps))
            ->when($param('payment_method'), fn ($q, $pm) => $q->where('payment_method', $pm))
            ->when($param('area'), fn ($q, $area) => $q->where('delivery_area', $area))
            ->when($param('from'), fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($param('to'), fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->when($param('min_total') !== '', fn ($q) => $q->where('total', '>=', (float) $param('min_total')))
            ->when($param('max_total') !== '', fn ($q) => $q->where('total', '<=', (float) $param('max_total')))
            ->when($sort === 'oldest', fn ($q) => $q->oldest(), fn ($q) => $q->when(
                $sort === 'total_high',
                fn ($q2) => $q2->orderByDesc('total'),
                fn ($q2) => $q2->when($sort === 'total_low', fn ($q3) => $q3->orderBy('total'), fn ($q3) => $q3->latest())
            ));
    }

    /** $direction: +1 returns stock to the shelf, -1 takes it back off. */
    private function adjustStock(Order $order, int $direction): void
    {
        $comboQtys = [];
        foreach ($order->items()->with('product.variants')->get() as $item) {
            $item->product?->increment('stock', $direction * $item->quantity);

            // Variant orders also hold the variant's own stock: find it by the saved size/colour options.
            $this->variantFor($item)?->increment('stock', $direction * $item->quantity);

            if ($item->product?->is_combo) {
                $comboQtys[$item->product_id] = ($comboQtys[$item->product_id] ?? 0) + $item->quantity;
            }
        }

        // Combo offers: their items go back to (or come off) the shelf as well.
        foreach (\App\Support\ComboStock::itemsFor($comboQtys) as $productId => $qty) {
            Product::whereKey($productId)->increment('stock', $direction * $qty);
        }
    }

    /** The variant an order item was ordered as, matched by its saved options (null for simple lines). */
    private function variantFor(OrderItem $item): ?ProductVariant
    {
        $options = is_array($item->options) ? array_filter($item->options) : [];

        return $item->product && $options ? $this->matchVariant($item->product->variants, $options) : null;
    }

    /** First variant whose attributes hold every one of these options. */
    private function matchVariant($variants, array $options): ?ProductVariant
    {
        return $variants->first(function ($v) use ($options) {
            if (! is_array($v->attributes)) {
                return false;
            }
            foreach ($options as $key => $value) {
                if ((string) ($v->attributes[$key] ?? '') !== (string) $value) {
                    return false;
                }
            }

            return true;
        });
    }

    /**
     * [variant, error] for a new order line. A product with variants must be ordered
     * as one of its active variants (picked by id, or matched by posted options).
     */
    private function chooseVariant(Product $product, mixed $variantId, array $options = []): array
    {
        if ($product->variants->isEmpty()) {
            return [null, null];
        }

        $active = $product->variants->where('is_active', true);
        $variant = filled($variantId)
            ? $active->firstWhere('id', (int) $variantId)
            : ($options ? $this->matchVariant($active, $options) : null);

        return $variant
            ? [$variant, null]
            : [null, "Choose an available size / colour for {$product->name}."];
    }

    /** The variant's own price when it has one, else the product price (as the cart does). */
    private function unitPrice(Product $product, ?ProductVariant $variant): float
    {
        return $variant && (float) $variant->current_price > 0 ? (float) $variant->current_price : (float) $product->price;
    }

    /**
     * Stock held by these lines: ['products' => [id => qty], 'variants' => [id => qty]].
     * Lines are order items (variant matched by options) or resolved lines with a variant_id.
     */
    private function reservedBy(iterable $lines): array
    {
        $reserved = ['products' => [], 'variants' => []];

        foreach ($lines as $line) {
            $productId = (int) data_get($line, 'product_id');

            if (! $productId) {
                continue;
            }

            $quantity = (int) data_get($line, 'quantity');
            $reserved['products'][$productId] = ($reserved['products'][$productId] ?? 0) + $quantity;

            $variantId = (int) ($line instanceof OrderItem ? $this->variantFor($line)?->id : data_get($line, 'variant_id'));
            if ($variantId) {
                $reserved['variants'][$variantId] = ($reserved['variants'][$variantId] ?? 0) + $quantity;
            }
        }

        // Combo offers hold their items' stock too.
        $comboIds = $reserved['products'] ? Product::whereIn('id', array_keys($reserved['products']))->where('is_combo', true)->pluck('id')->all() : [];
        $comboQtys = array_intersect_key($reserved['products'], array_flip($comboIds));
        foreach (\App\Support\ComboStock::itemsFor($comboQtys) as $productId => $qty) {
            $reserved['products'][$productId] = ($reserved['products'][$productId] ?? 0) + $qty;
        }

        return $reserved;
    }

    /**
     * Move stock from the $old reservation to the $new one (see reservedBy()).
     * Refuses with a validation error, before touching anything, when a variant or
     * a simple product doesn't have enough stock for the extra units. For a product
     * with variants the variant's stock is the real limit and products.stock (the
     * overall total) is taken down only as far as zero, as the shop checkout does.
     */
    private function applyStockChange(array $old, array $new): void
    {
        $errors = [];

        $variantIds = array_unique(array_merge(array_keys($old['variants'] ?? []), array_keys($new['variants'] ?? [])));
        $variants = $variantIds
            ? ProductVariant::with('product:id,name')->whereIn('id', $variantIds)->lockForUpdate()->get()->keyBy('id')
            : collect();
        $variantDeltas = [];

        foreach ($variantIds as $id) {
            $variant = $variants[$id] ?? null;
            $delta = ($new['variants'][$id] ?? 0) - ($old['variants'][$id] ?? 0); // > 0: take more off the shelf

            if (! $variant || $delta === 0) {
                continue;
            }

            if ($delta > 0 && $variant->stock < $delta) {
                $available = max(0, $variant->stock + ($old['variants'][$id] ?? 0));
                $label = ($variant->product?->name ?? 'this product').' ('.implode(' / ', (array) $variant->attributes).')';
                $errors[] = "Only {$available} units of {$label} are available.";
            }

            $variantDeltas[$id] = $delta;
        }

        $ids = array_unique(array_merge(array_keys($old['products'] ?? []), array_keys($new['products'] ?? [])));
        $products = $ids
            ? Product::withCount('variants')->whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id')
            : collect();
        $deltas = [];

        foreach ($ids as $id) {
            $product = $products[$id] ?? null;
            $delta = ($new['products'][$id] ?? 0) - ($old['products'][$id] ?? 0);

            if (! $product || $delta === 0) {
                continue;
            }

            if ($product->variants_count > 0) {
                // Never below zero; the variant check above guards against overselling.
                $delta = $delta > 0 ? min($delta, max(0, (int) $product->stock)) : $delta;
            } elseif ($delta > 0 && $product->stock < $delta) {
                $available = max(0, $product->stock + ($old['products'][$id] ?? 0));
                $errors[] = "Only {$available} units of {$product->name} are available.";
            }

            if ($delta !== 0) {
                $deltas[$id] = $delta;
            }
        }

        if ($errors) {
            throw ValidationException::withMessages(['items' => $errors]);
        }

        foreach ($variantDeltas as $id => $delta) {
            $delta > 0
                ? $variants[$id]->decrement('stock', $delta)
                : $variants[$id]->increment('stock', -$delta);
        }

        foreach ($deltas as $id => $delta) {
            $delta > 0
                ? $products[$id]->decrement('stock', $delta)
                : $products[$id]->increment('stock', -$delta);
        }
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'SF'.now()->format('ymd').strtoupper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
