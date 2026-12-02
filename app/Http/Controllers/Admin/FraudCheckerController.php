<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedPhone;
use App\Models\Order;
use App\Models\SteadfastIntegration;
use App\Services\FraudChecker;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Admin → Fraud Checker: orders from phones whose earlier parcels were not received
 * (or that are blocked) wait here for an approve / reject decision.
 */
class FraudCheckerController extends Controller
{
    public const TABS = ['flagged' => 'Needs review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'blocked' => 'Blocked numbers'];

    public function index(Request $request)
    {
        $tab = is_string($t = $request->query('tab')) && array_key_exists($t, self::TABS) ? $t : 'flagged';
        $search = is_string($s = $request->query('phone')) ? trim($s) : '';

        $counts = [
            'flagged' => Order::where('fraud_status', 'flagged')->count(),
            'approved' => Order::where('fraud_status', 'approved')->count(),
            'rejected' => Order::where('fraud_status', 'rejected')->count(),
            'blocked' => BlockedPhone::count(),
        ];

        $orders = null;
        $blocked = null;
        $histories = [];

        if ($tab === 'blocked') {
            $blocked = BlockedPhone::with('blocker:id,name')->latest()->paginate(30)->withQueryString();
        } else {
            $orders = Order::with('items', 'fraudChecker:id,name')
                ->where('fraud_status', $tab)
                ->when($tab === 'flagged', fn ($q) => $q->oldest(), fn ($q) => $q->latest('fraud_checked_at'))
                ->paginate(20)
                ->withQueryString();

            foreach ($orders as $order) {
                $histories[$order->id] = FraudChecker::history($order->phone, $order->id);
            }
        }

        // Phone search: the number's full history (and courier record) without an order.
        $lookup = null;
        if ($search !== '') {
            $normalized = FraudChecker::normalize($search);
            $lookup = $normalized
                ? FraudChecker::history($normalized)
                : ['error' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'];
        }

        $steadfast = SteadfastIntegration::first();

        return view('admin.fraud-checker.index', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'counts' => $counts,
            'orders' => $orders,
            'blocked' => $blocked,
            'histories' => $histories,
            'search' => $search,
            'lookup' => $lookup,
            'steadfastReady' => (bool) ($steadfast?->api_key && $steadfast?->secret_key),
        ]);
    }

    /** Looks fine: take it out of the review queue and process it as usual. */
    public function approve(Request $request, Order $order)
    {
        $order->forceFill([
            'fraud_status' => 'approved',
            'fraud_checked_at' => now(),
            'fraud_checked_by' => $request->user()->id,
        ])->save();

        return back()->with('status', "Order #{$order->order_number} approved — continue processing it as usual.");
    }

    /** Reject: cancel the order through the normal status logic (stock is given back). */
    public function reject(Request $request, Order $order)
    {
        $data = $request->validate(['block' => ['nullable', 'boolean']]);

        $fraud = [
            'fraud_status' => 'rejected',
            'fraud_checked_at' => now(),
            'fraud_checked_by' => $request->user()->id,
        ];

        try {
            if (in_array($order->status, ['delivered', 'returned'], true)) {
                // Already finished at the courier: only record the decision.
                $order->forceFill($fraud)->save();
            } else {
                app(OrderController::class)->changeStatus($order, 'cancelled', $fraud);
            }
        } catch (ValidationException $e) {
            return back()->with('error', 'Could not reject: '.implode(' ', $e->validator->errors()->all()));
        }

        $message = "Order #{$order->order_number} rejected and cancelled (stock restored).";

        if (! empty($data['block']) && ($phone = FraudChecker::normalize($order->phone))) {
            $this->blockNumber($phone, 'Rejected order '.$order->order_number, $request->user()->id);
            $message .= " {$phone} is now blocked.";
        }

        return back()->with('status', $message);
    }

    public function block(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $phone = FraudChecker::normalize($data['phone']);
        if (! $phone) {
            return back()->with('error', 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).');
        }

        $this->blockNumber($phone, $data['reason'] ?? null, $request->user()->id);

        return back()->with('status', "{$phone} blocked. Its future orders will land in the Fraud Checker.");
    }

    public function unblock(BlockedPhone $blockedPhone)
    {
        $phone = $blockedPhone->phone;
        $blockedPhone->delete();

        return back()->with('status', "{$phone} unblocked.");
    }

    private function blockNumber(string $phone, ?string $reason, ?int $userId): void
    {
        BlockedPhone::updateOrCreate(['phone' => $phone], array_filter([
            'reason' => $reason,
            'blocked_by' => $userId,
        ], fn ($v) => $v !== null));
    }
}
