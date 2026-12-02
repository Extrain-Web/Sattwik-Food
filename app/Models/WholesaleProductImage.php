<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesaleProductImage extends Model
{
    protected $fillable = ['wholesale_product_id', 'image', 'sort_order'];

    public function product()
    {
        return $this->belongsTo(WholesaleProduct::class, 'wholesale_product_id');
    }
}
