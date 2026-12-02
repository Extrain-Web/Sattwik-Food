<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

class Cart
{
    private const SESSION_KEY = 'cart_items';

    /** Names of lines dropped because the product/variant is no longer on sale. */
    private const DROPPED_KEY = 'cart_dropped';

    /** Session key for a cart line: one line per variant, or per option set for plain products. */
    public static function lineKey(Product $product, array $options = [], ?int $variantId = null): string
    {
        if ($variantId) {
            return $product->id.'_v'.$variantId;
        }

        ksort($options);

        return $product->id.'_'.md5(json_encode($options));
    }

    public function add(Product $product, int $quantity = 1, array $options = [], ?int $variantId = null): void
    {
        $items = $this->raw();

        ksort($options);
        $cartItemId = self::lineKey($product, $options, $variantId);

        if (isset($items[$cartItemId])) {
            $items[$cartItemId]['quantity'] += $quantity;
        } else {
            $items[$cartItemId] = [
                'id' => $cartItemId,
                'product_id' => $product->id,
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'options' => $options
            ];
        }

        session([self::SESSION_KEY => $items]);
    }

    /** Quantity already in the cart for this product (and variant), across all of its lines. */
    public function quantityFor(Product $product, ?int $variantId = null): int
    {
        return (int) collect($this->raw())
            ->filter(fn ($item) => (int) $item['product_id'] === $product->id
                && (int) ($item['variant_id'] ?? 0) === (int) $variantId)
            ->sum('quantity');
    }

    public function update(string $cartItemId, int $quantity): void
    {
        $items = $this->raw();

        if (isset($items[$cartItemId])) {
            if ($quantity <= 0) {
                unset($items[$cartItemId]);
            } else {
                $items[$cartItemId]['quantity'] = $quantity;
            }
            session([self::SESSION_KEY => $items]);
        }
    }

    public function remove(string $cartItemId): void
    {
        $items = $this->raw();
        if (isset($items[$cartItemId])) {
            unset($items[$cartItemId]);
            session([self::SESSION_KEY => $items]);
        }
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function raw(): array
    {
        return session(self::SESSION_KEY, []);
    }

    /**
     * Message about lines removed since the last call (product hidden, variant
     * gone, …), or null. Removes the message once read.
     */
    public function pullDroppedMessage(): ?string
    {
        $names = session()->pull(self::DROPPED_KEY, []);

        return $names
            ? 'Removed from your cart because it is no longer available: '.implode(', ', array_unique($names)).'.'
            : null;
    }

    public function items(): Collection
    {
        $raw = $this->raw();

        if (empty($raw)) {
            return collect();
        }

        $productIds = collect($raw)->pluck('product_id')->unique()->toArray();
        $products = Product::with(['images', 'variants'])->whereIn('id', $productIds)->get()->keyBy('id');

        $dropped = [];

        $lines = collect($raw)->map(function ($item) use ($products, &$dropped) {
            $product = $products->get($item['product_id']);

            // Hidden or deleted products can't be bought any more.
            if (! $product || ! $product->is_active) {
                $dropped[$item['id']] = $product?->name ?? 'a product';

                return null;
            }

            $variant = null;
            $activeVariants = $product->variants->where('is_active', true);

            if ($product->variants->isNotEmpty()) {
                if (! empty($item['variant_id'])) {
                    $variant = $activeVariants->firstWhere('id', $item['variant_id']);
                } elseif (! empty($item['options'])) {
                    // Older lines stored the chosen options instead of the variant id.
                    $variant = $activeVariants->first(function ($v) use ($item) {
                        if (! is_array($v->attributes)) return false;
                        foreach ($item['options'] as $k => $val) {
                            if (($v->attributes[$k] ?? null) != $val) return false;
                        }
                        return true;
                    });
                }

                // A variant product needs a (still active) variant to be shipped.
                if (! $variant) {
                    $dropped[$item['id']] = $product->name;

                    return null;
                }
            }

            $price = $variant && (float) $variant->current_price > 0
                ? (float) $variant->current_price
                : (float) $product->price;

            return (object) [
                'id' => $item['id'],
                'product' => $product,
                'variant' => $variant,
                'variant_id' => $variant?->id,
                'quantity' => $item['quantity'],
                'stock' => $variant ? (int) $variant->stock : (int) $product->stock,
                'options' => $variant && is_array($variant->attributes) ? $variant->attributes : ($item['options'] ?? []),
                'price' => $price,
                'subtotal' => $price * $item['quantity'],
            ];
        })->filter();

        if ($dropped) {
            session([
                self::SESSION_KEY => array_diff_key($raw, $dropped),
                self::DROPPED_KEY => array_merge(session(self::DROPPED_KEY, []), array_values($dropped)),
            ]);
        }

        return $lines;
    }

    public function count(): int
    {
        return collect($this->raw())->sum('quantity');
    }

    public function subtotal(): float
    {
        return (float) $this->items()->sum('subtotal');
    }
}
