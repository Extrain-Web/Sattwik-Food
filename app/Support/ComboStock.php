<?php

namespace App\Support;

use App\Models\ComboItem;

/**
 * Combo offers have no stock of their own: selling one takes its items off the
 * shelf, cancelling / returning it puts them back. These helpers translate
 * "N × combo" into the item quantities.
 */
class ComboStock
{
    /** A combo product's own stock value: never the limit (items are), but must pass the normal checks. */
    public const OWN_STOCK = 100000;

    /**
     * Item quantities for the given combo quantities.
     *
     * @param  array<int,int>  $comboQtys  combo product id => quantity
     * @return array<int,int> item product id => quantity
     */
    public static function itemsFor(array $comboQtys): array
    {
        $comboQtys = array_filter($comboQtys, fn ($q) => $q > 0);
        if ($comboQtys === []) {
            return [];
        }

        $out = [];
        foreach (ComboItem::whereIn('combo_id', array_keys($comboQtys))->get() as $item) {
            $out[$item->product_id] = ($out[$item->product_id] ?? 0) + $item->quantity * $comboQtys[$item->combo_id];
        }

        return $out;
    }
}
