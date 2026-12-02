<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesaleOrder extends Model
{
    use WholesaleSearchable;

    public const STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    public const BADGES = [
        'pending' => 'bg-amber-100 text-amber-700',
        'confirmed' => 'bg-blue-100 text-blue-700',
        'processing' => 'bg-indigo-100 text-indigo-700',
        'shipped' => 'bg-purple-100 text-purple-700',
        'delivered' => 'bg-emerald-100 text-emerald-700',
        'cancelled' => 'bg-red-100 text-red-600',
    ];

    protected $fillable = [
        'order_number', 'user_id', 'name', 'company_name', 'phone', 'email', 'city', 'address', 'note',
        'total_cases', 'total_units', 'total', 'status', 'admin_note',
    ];

    protected function casts(): array
    {
        return ['total' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        // WS-000001 style numbers, assigned once the row has an id.
        static::created(function (self $o) {
            if (str_starts_with((string) $o->order_number, 'TMP-')) {
                $o->order_number = 'WS-'.str_pad((string) $o->id, 6, '0', STR_PAD_LEFT);
                $o->saveQuietly();
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(WholesaleOrderItem::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::BADGES[$this->status] ?? 'bg-gray-100 text-gray-600';
    }
}
