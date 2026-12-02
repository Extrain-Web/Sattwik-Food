<?php

namespace App\Http\Controllers;

use App\Models\Product;

class OfferController extends Controller
{
    public function index()
    {
        $products = Product::with(['category', 'images', 'brand', 'variants'])
            ->active()
            ->whereNotNull('old_price')
            ->whereRaw('(old_price - price) > 0')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('offers', compact('products'));
    }
}
