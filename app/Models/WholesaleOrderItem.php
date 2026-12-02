<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesaleOrderItem extends Model
{
    protected $fillable = [
        'wholesale_order_id', 'wholesale_product_id', 'product_name', 'sku', 'size', 'sales_unit',
        'case_qty', 'cases', 'units', 'unit_price', 'subtotal',
    ];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function order()
    {
        return $this->belongsTo(WholesaleOrder::class, 'wholesale_order_id');
    }

    public function product()
    {
        return $this->belongsTo(WholesaleProduct::class, 'wholesale_product_id');
    }
}
