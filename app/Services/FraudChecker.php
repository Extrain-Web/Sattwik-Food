<?php

namespace App\Services;

use App\Models\AbandonedCheckout;
use App\Models\BlockedPhone;
use App\Models\Order;
use Illuminate\Support\Collection;

/**
 * Cash-on-delivery protection: a new order is flagged for review when the same
 * phone already has a parcel that came back undelivered ("returned"), is on the
 * blocked list, or cancelled several orders recently.
 */
class FraudChecker
{
    /** Cancelled orders within this many days that also trigger a flag. */
    public const CANCEL_WINDOW_DAYS = 30;

    public const CANCEL_THRESHOLD = 2;

    /** 01XXXXXXXXX, or null when it isn't a valid Bangladeshi mobile number. */
    public static function normalize(?string $phone): ?string
    {
        return AbandonedCheckout::normalizePhone($phone);
    }

    /** Every order (newest first) placed with this phone, however it was typed. */
    public static function ordersForPhone(?string $phone, ?int $exceptOrderId = null): Collection
    {
        $normalized = self::normalize($phone);
        if (! $normalized) {
            return collect();
        }

        // Rough SQL match on the last 10 digits (spaces, dashes and + stripped), then exact in PHP.
        $tail = substr($normalized, 1);

        return Order::query()
            ->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '.', '') LIKE ?", ['%'.$tail])
            ->when($exceptOrderId, fn ($q) => $q->whereKeyNot($exceptOrderId))
            ->latest()
            ->get()
            ->filter(fn (Order $o) => self::normalize($o->phone) === $normalized)
            ->values();
    }

    /** Delivery history of a phone: counts, success rate and the orders themselves. */
    public static function history(?string $phone, ?int $exceptOrderId = null): array
    {
        $orders = self::ordersForPhone($phone, $exceptOrderId);
        $delivered = $orders->where('status', 'delivered')->count();
        $returned = $orders->where('status', 'returned')->count();
        $cancelled = $orders->where('status', 'cancelled')->count();

        return [
            'phone' => self::normalize($phone),
            'total' => $orders->count(),
            'delivered' => $delivered,
            'returned' => $returned,
            'cancelled' => $cancelled,
            'open' => $orders->count() - $delivered - $returned - $cancelled,
            // Of the parcels that reached an outcome at the door: how many were taken.
            'success_rate' => ($delivered + $returned) > 0 ? round($delivered / ($delivered + $returned) * 100) : null,
            'orders' => $orders,
            'blocked' => ($p = self::normalize($phone)) ? BlockedPhone::where('phone', $p)->first() : null,
        ];
    }

    /** Human-readable reason this order should be reviewed, or null when it looks fine. */
    public static function reasonFor(Order $order): ?string
    {
        $normalized = self::normalize($order->phone);
        if (! $normalized) {
            return null;
        }

        $reasons = [];

        if ($blocked = BlockedPhone::where('phone', $normalized)->first()) {
            $reasons[] = 'Phone number is on the blocked list'.($blocked->reason ? ' ('.$blocked->reason.')' : '');
        }

        $previous = self::ordersForPhone($normalized, $order->id);

        $returned = $previous->where('status', 'returned');
        if ($returned->isNotEmpty()) {
            $n = $returned->count();
            $reasons[] = $n.' previous parcel'.($n > 1 ? 's' : '').' not received ('.self::numbers($returned).')';
        }

        $recentCancelled = $previous->where('status', 'cancelled')
            ->filter(fn (Order $o) => $o->created_at && $o->created_at->gte(now()->subDays(self::CANCEL_WINDOW_DAYS)));
        if ($recentCancelled->count() >= self::CANCEL_THRESHOLD) {
            $reasons[] = $recentCancelled->count().' orders cancelled in the last '.self::CANCEL_WINDOW_DAYS.' days ('.self::numbers($recentCancelled).')';
        }

        return $reasons ? implode('; ', $reasons) : null;
    }

    /** Flag the order when it needs review (used by the Order "created" hook). */
    public static function check(Order $order): void
    {
        if ($order->fraud_status !== null) {
            return;
        }

        $reason = self::reasonFor($order);

        if ($reason) {
            $order->forceFill(['fraud_status' => 'flagged', 'fraud_reason' => $reason])->saveQuietly();
        }
    }

    public static function pendingCount(): int
    {
        return Order::where('fraud_status', 'flagged')->count();
    }

    private static function numbers(Collection $orders): string
    {
        $list = $orders->take(5)->pluck('order_number')->implode(', ');

        return $orders->count() > 5 ? $list.', …' : $list;
    }
}
