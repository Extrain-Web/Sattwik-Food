<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    /** Statuses in which the order holds no stock (it was given back to the shelf). */
    public const STOCK_RELEASED_STATUSES = ['cancelled', 'returned'];

    public const STATUS_LABELS = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'returned' => 'Returned / Not received',
    ];

    public static function statusLabel(?string $status): string
    {
        return self::STATUS_LABELS[$status] ?? ucfirst((string) $status);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabel($this->status);
    }

    public static function releasesStock(?string $status): bool
    {
        return in_array($status, self::STOCK_RELEASED_STATUSES, true);
    }

    /** Fraud Checker: flagged and waiting for an admin decision. */
    public function isFraudFlagged(): bool
    {
        return $this->fraud_status === 'flagged';
    }

    public function fraudChecker()
    {
        return $this->belongsTo(User::class, 'fraud_checked_by');
    }

    protected $fillable = [
        'order_number',
        'user_id',
        'name',
        'phone',
        'email',
        'address',
        'city',
        'thana',
        'area',
        'delivery_area',
        'delivery_type',
        'notes',
        'subtotal',
        'coupon_code',
        'discount',
        'shipping_fee',
        'total',
        'status',
        'courier_name',
        'tracking_number',
        'steadfast_consignment_id',
        'steadfast_tracking_code',
        'steadfast_status',
        'steadfast_response',
        'admin_note',
        'payment_method',
        'payment_status',
        'ga_client_id',
        'ga_session_id',
        'purchase_tracked_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'purchase_tracked_at' => 'datetime',
            'fraud_checked_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function getPaymentMethodNameAttribute()
    {
        if ($this->payment_method === 'cod') {
            return 'Cash on Delivery';
        }

        if ($this->payment_method === 'piprapay') {
            $payment = $this->payments()->where('status', 'completed')->latest()->first();
            if ($payment && isset($payment->raw_response['payment_method'])) {
                return $payment->raw_response['payment_method'];
            }
            if ($payment && isset($payment->raw_response['payment_network'])) {
                return $payment->raw_response['payment_network'];
            }
            return 'Online Payment';
        }

        if (\App\Support\PaymentMethods::isManual($this->payment_method)) {
            return \App\Support\PaymentMethods::label($this->payment_method);
        }

        return strtoupper($this->payment_method);
    }

    /** The bKash / Nagad / Rocket send-money record of this order (null for other methods). */
    public function manualPayment(): ?Payment
    {
        if (! \App\Support\PaymentMethods::isManual($this->payment_method)) {
            return null;
        }

        $payments = $this->relationLoaded('payments') ? $this->payments : $this->payments()->get();

        return $payments->where('gateway', $this->payment_method)->sortByDesc('id')->first();
    }

    /** "bKash (TrxID 8N7A6D5C4B) — verifying" etc.; the plain method name for other methods. */
    public function getPaymentSummaryAttribute(): string
    {
        $payment = $this->manualPayment();

        if (! $payment) {
            return $this->payment_method_name;
        }

        $state = match (true) {
            $payment->status === 'completed' => 'verified',
            in_array($payment->status, ['rejected', 'failed'], true) => 'rejected',
            default => 'verifying',
        };

        return $this->payment_method_name.' (TrxID '.$payment->transaction_id.') — '.$state;
    }

    /** What the rider collects: 0 when paid, otherwise the total less any verified advance. */
    public function getCodDueAttribute(): float
    {
        if ($this->payment_status === 'paid') {
            return 0.0;
        }

        $advance = ($payment = $this->manualPayment()) && $payment->status === 'completed' ? (float) $payment->amount : 0.0;

        return max(0.0, round((float) $this->total - $advance, 2));
    }
}
