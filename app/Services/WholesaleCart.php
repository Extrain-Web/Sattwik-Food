<?php

namespace App\Services;

use App\Models\WholesaleProduct;
use Illuminate\Support\Collection;

/**
 * Session cart for verified wholesalers. Quantities are counted in CASES;
 * each case holds `case_qty` units priced at the per-unit wholesale price.
 */
class WholesaleCart
{
    private const KEY = 'wholesale_cart';

    /** Names of the products the last lines() call dropped from the cart. */
    public array $removed = [];

    /** @return array<int, int> product_id => cases */
    public function raw(): array
    {
        return array_filter((array) session(self::KEY, []), fn ($c) => (int) $c > 0);
    }

    /** Returns the number of cases now in the cart for this product. */
    public function set(WholesaleProduct $product, int $cases): int
    {
        $items = $this->raw();
        if ($cases <= 0) {
            unset($items[$product->id]);
        } else {
            $items[$product->id] = min(9999, max($cases, (int) $product->min_cases));
        }
        session([self::KEY => $items]);

        return $items[$product->id] ?? 0;
    }

    public function add(WholesaleProduct $product, int $cases): int
    {
        return $this->set($product, ($this->raw()[$product->id] ?? 0) + max(1, $cases));
    }

    public function remove(int $productId): void
    {
        $items = $this->raw();
        unset($items[$productId]);
        session([self::KEY => $items]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    /** Number of products the cart really keeps (same rules as lines()). */
    public function count(): int
    {
        return $this->lines()->count();
    }

    /** Cart lines with live product data; inactive, hidden, removed or out-of-stock products are dropped (and the visitor is told). */
    public function lines(): Collection
    {
        $raw = $this->raw();
        if (! $raw) {
            return collect();
        }

        $products = WholesaleProduct::visible()->where('in_stock', true)->whereIn('id', array_keys($raw))->get()->keyBy('id');

        $missing = array_diff(array_keys($raw), $products->keys()->all());
        if ($missing) {
            session([self::KEY => array_diff_key($raw, array_flip($missing))]);
            $names = WholesaleProduct::whereIn('id', $missing)->pluck('name')->all();
            $this->removed = $names ?: ['A product'];
            session()->now('wholesale_error', implode(', ', $this->removed).' '.(count($this->removed) > 1 ? 'are no longer available and were' : 'is no longer available and was').' removed from your cart.');
        }

        return collect($raw)->map(function ($cases, $id) use ($products) {
            $p = $products->get($id);
            if (! $p) {
                return null;
            }
            $cases = max((int) $cases, (int) $p->min_cases);
            $units = $cases * max(1, (int) $p->case_qty);

            return (object) [
                'product' => $p,
                'cases' => $cases,
                'units' => $units,
                'unit_price' => (float) $p->price,
                'subtotal' => round($units * (float) $p->price, 2),
            ];
        })->filter()->values();
    }

    public function totals(?Collection $lines = null): array
    {
        $lines ??= $this->lines();

        return [
            'cases' => (int) $lines->sum('cases'),
            'units' => (int) $lines->sum('units'),
            'total' => round((float) $lines->sum('subtotal'), 2),
        ];
    }
}
