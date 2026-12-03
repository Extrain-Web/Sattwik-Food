<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One product (× quantity) inside a combo offer. The combo itself is a Product with is_combo = true. */
class ComboItem extends Model
{
    protected $fillable = ['combo_id', 'product_id', 'quantity', 'sort_order'];

    protected $casts = [
        'quantity' => 'integer',
        'sort_order' => 'integer',
    ];

    public function combo()
    {
        return $this->belongsTo(Product::class, 'combo_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
