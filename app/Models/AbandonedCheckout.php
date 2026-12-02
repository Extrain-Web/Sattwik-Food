<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A checkout the shopper started (typed a valid phone number) but did not
 * finish. Captured from the checkout page; shown in Admin → Orders →
 * Incomplete Orders so the shop can call / WhatsApp the customer.
 */
class AbandonedCheckout extends Model
{
    /** Minutes without activity before a checkout counts as abandoned. */
    public const ABANDON_AFTER_MINUTES = 30;

    public const STATUSES = ['new', 'contacted', 'recovered', 'lost'];

    protected $fillable = [
        'session_key', 'user_id', 'name', 'phone', 'email', 'address', 'city', 'thana', 'notes',
        'items', 'subtotal', 'status', 'admin_note', 'order_id', 'ip_address',
        'last_activity_at', 'contacted_at', 'recovered_at',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'subtotal' => 'decimal:2',
            'last_activity_at' => 'datetime',
            'contacted_at' => 'datetime',
            'recovered_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** 01XXXXXXXXX, or null when it is not a valid Bangladeshi mobile number. */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (str_starts_with($digits, '88')) {
            $digits = substr($digits, 2);
        }

        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : null;
    }

    /** Still on the checkout page (active within the last 30 minutes). */
    public function isInProgress(): bool
    {
        return $this->status === 'new'
            && $this->last_activity_at
            && $this->last_activity_at->gt(now()->subMinutes(self::ABANDON_AFTER_MINUTES));
    }

    /** Not yet ordered and idle for 30+ minutes. */
    public function scopeAbandoned(Builder $query): Builder
    {
        return $query->whereIn('status', ['new', 'contacted'])
            ->where('last_activity_at', '<=', now()->subMinutes(self::ABANDON_AFTER_MINUTES));
    }

    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', 'new')
            ->where('last_activity_at', '>', now()->subMinutes(self::ABANDON_AFTER_MINUTES));
    }

    public function itemCount(): int
    {
        return (int) collect($this->items)->sum('quantity');
    }

    /** wa.me link with a ready-made Bangla reminder. */
    public function whatsappUrl(): string
    {
        $name = trim((string) $this->name) ?: 'স্যার/ম্যাডাম';
        $products = collect($this->items)->pluck('name')->take(3)->implode(', ');
        $message = "আসসালামু আলাইকুম {$name}, Sattwik Foods থেকে বলছি। আপনি আমাদের সাইটে {$products} অর্ডার করতে গিয়ে শেষ করেননি। "
            .'কোনো সমস্যা হলে জানাবেন, আমরা অর্ডারটি কনফার্ম করে দিতে পারি।';

        return 'https://wa.me/88'.$this->phone.'?text='.rawurlencode($message);
    }

    /**
     * Called when an order is placed. A checkout that was abandoned (idle for
     * 30+ minutes) or followed up by the shop counts as "recovered"; one that
     * simply went straight through is removed — it was never abandoned.
     */
    public static function resolveForOrder(Order $order, ?string $sessionKey = null, ?int $checkoutId = null, bool $viaAdmin = false): void
    {
        $phone = self::normalizePhone($order->phone);

        $matches = self::query()
            ->whereIn('status', ['new', 'contacted', 'lost'])
            ->where('created_at', '>=', now()->subDays(30))
            ->where(function ($q) use ($phone, $sessionKey, $checkoutId) {
                $q->whereRaw('1 = 0');
                if ($phone) {
                    $q->orWhere('phone', $phone);
                }
                if ($sessionKey) {
                    $q->orWhere('session_key', $sessionKey);
                }
                if ($checkoutId) {
                    $q->orWhere('id', $checkoutId);
                }
            })
            ->get();

        foreach ($matches as $checkout) {
            $wasAbandoned = $checkout->status !== 'new'
                || ($viaAdmin && $checkout->id === $checkoutId)
                || ($checkout->last_activity_at && $checkout->last_activity_at->lte(now()->subMinutes(self::ABANDON_AFTER_MINUTES)));

            if ($wasAbandoned) {
                $checkout->update(['status' => 'recovered', 'order_id' => $order->id, 'recovered_at' => now()]);
            } else {
                $checkout->delete();
            }
        }
    }
}
