<?php

namespace App\Http\Controllers;

use App\Models\WholesaleProduct;
use App\Services\WholesaleCart;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WholesaleCartController extends Controller
{
    public function index(WholesaleCart $cart)
    {
        $lines = $cart->lines();

        return view('wholesale.cart', ['lines' => $lines, 'totals' => $cart->totals($lines)]);
    }

    public function add(Request $request, WholesaleProduct $product, WholesaleCart $cart)
    {
        abort_unless(WholesaleProduct::visible()->whereKey($product->id)->exists(), 404);
        if (! $product->in_stock) {
            return back()->with('wholesale_error', "\"{$product->name}\" is out of stock right now.");
        }

        $cases = (int) $request->validate(['cases' => ['required', 'integer', 'min:1', 'max:9999']], $this->messages())['cases'];
        $wanted = ($cart->raw()[$product->id] ?? 0) + $cases;
        $stored = $cart->add($product, $cases);

        return back()->with('wholesale_notice', "Added {$product->name} to your wholesale cart.".$this->adjusted($product, $wanted, $stored))->with('wholesale_added', true);
    }

    public function update(Request $request, WholesaleProduct $product, WholesaleCart $cart)
    {
        $cases = (int) $request->validate(['cases' => ['required', 'integer', 'min:0', 'max:9999']], $this->messages())['cases'];
        $stored = $cart->set($product, $cases);

        return redirect()->route('wholesale.cart')->with('wholesale_notice', 'Cart updated.'.$this->adjusted($product, $cases, $stored));
    }

    private function messages(): array
    {
        return [
            'cases.required' => 'Please enter the number of cases.',
            'cases.integer' => 'The number of cases must be a whole number.',
            'cases.min' => 'Please order at least :min case.',
            'cases.max' => 'You can order at most :max cases of one product.',
        ];
    }

    /** Explains when the cart raised the quantity to the product's minimum (or capped it). */
    private function adjusted(WholesaleProduct $product, int $wanted, int $stored): string
    {
        if ($wanted > 0 && $stored > $wanted) {
            return " Minimum order for {$product->name} is {$stored} ".Str::plural('case', $stored).". Quantity set to {$stored}.";
        }
        if ($stored < $wanted) {
            return " You can order at most {$stored} cases of one product, so the quantity was set to {$stored}.";
        }

        return '';
    }

    public function remove(WholesaleProduct $product, WholesaleCart $cart)
    {
        $cart->remove($product->id);

        return redirect()->route('wholesale.cart')->with('wholesale_notice', 'Removed from cart.');
    }
}
