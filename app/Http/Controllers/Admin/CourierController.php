<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SteadfastIntegration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Admin → Courier: every order's Steadfast state in one place — what is ready
 * to book, what is on the way, delivered or returned — with book / refresh
 * actions (they call the existing Steadfast endpoints).
 */
class CourierController extends Controller
{
    /** Steadfast delivery statuses → [label, Bangla hint, badge classes]. */
    public const STATUS_LABELS = [
        'pending' => ['Pending', 'পিকআপ / ডেলিভারির অপেক্ষায়', 'bg-amber-100 text-amber-700'],
        'in_review' => ['In review', 'Steadfast যাচাই করছে', 'bg-sky-100 text-sky-700'],
        'hold' => ['On hold', 'হোল্ডে আছে', 'bg-orange-100 text-orange-700'],
        'delivered_approval_pending' => ['Delivered (approval pending)', 'ডেলিভারি হয়েছে, অনুমোদন বাকি', 'bg-emerald-100 text-emerald-700'],
        'partial_delivered_approval_pending' => ['Partly delivered (approval pending)', 'আংশিক ডেলিভারি, অনুমোদন বাকি', 'bg-teal-100 text-teal-700'],
        'cancelled_approval_pending' => ['Cancelled (approval pending)', 'ক্যান্সেল, অনুমোদন বাকি', 'bg-rose-100 text-rose-700'],
        'unknown_approval_pending' => ['Unknown (approval pending)', 'অজানা, অনুমোদন বাকি', 'bg-gray-100 text-gray-700'],
        'delivered' => ['Delivered', 'ডেলিভারি সম্পন্ন', 'bg-green-100 text-green-700'],
        'partial_delivered' => ['Partly delivered', 'আংশিক ডেলিভারি', 'bg-teal-100 text-teal-700'],
        'cancelled' => ['Cancelled / Returned', 'ক্যান্সেল / ফেরত', 'bg-red-100 text-red-700'],
        'unknown' => ['Unknown', 'অজানা', 'bg-gray-100 text-gray-700'],
    ];

    private const TABS = ['ready', 'transit', 'delivered', 'returned', 'all'];

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'transit';
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';

        $query = $this->scope(Order::query(), $tab)
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('steadfast_consignment_id', 'like', "%{$search}%")
                    ->orWhere('steadfast_tracking_code', 'like', "%{$search}%");
            }))
            ->latest();

        $orders = $query->paginate(25)->withQueryString();

        $counts = [];
        foreach (self::TABS as $t) {
            $counts[$t] = $this->scope(Order::query(), $t)->count();
        }

        $codInTransit = (float) $this->scope(Order::query(), 'transit')->get()->sum(fn (Order $o) => $o->cod_due);

        $configured = (bool) optional(SteadfastIntegration::first(), fn ($s) => filled($s->api_key) && filled($s->secret_key) && $s->is_active);

        return view('admin.courier.index', [
            'orders' => $orders,
            'tab' => $tab,
            'search' => $search,
            'counts' => $counts,
            'codInTransit' => $codInTransit,
            'configured' => $configured,
            'labels' => self::STATUS_LABELS,
        ]);
    }

    private function scope(Builder $q, string $tab): Builder
    {
        $booked = fn (Builder $q) => $q->where(fn ($q) => $q->whereNotNull('steadfast_consignment_id')->orWhereNotNull('steadfast_tracking_code'));

        return match ($tab) {
            // Not sent to the courier yet and still deliverable.
            'ready' => $q->whereNull('steadfast_consignment_id')->whereNull('steadfast_tracking_code')
                ->whereIn('status', ['pending', 'processing'])
                ->where(fn ($q) => $q->whereNull('fraud_status')->orWhere('fraud_status', '!=', 'flagged')),
            'transit' => $booked($q)->whereNotIn('status', ['delivered', 'cancelled', 'returned'])
                ->where(fn ($q) => $q->whereNull('steadfast_status')->orWhereNotIn('steadfast_status', ['delivered', 'partial_delivered', 'cancelled'])),
            'delivered' => $booked($q)->where(fn ($q) => $q->where('status', 'delivered')->orWhereIn('steadfast_status', ['delivered', 'partial_delivered'])),
            'returned' => $booked($q)->where(fn ($q) => $q->whereIn('status', ['returned', 'cancelled'])->orWhere('steadfast_status', 'cancelled')),
            default => $booked($q),
        };
    }
}
