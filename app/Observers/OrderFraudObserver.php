<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\FraudChecker;
use Illuminate\Support\Facades\Log;

/** Runs the Fraud Checker on every new order (storefront checkout, admin, anything else). */
class OrderFraudObserver
{
    public function created(Order $order): void
    {
        // Orders an admin keys in by hand (Admin → Create Order) were already vetted by them.
        if (! app()->runningInConsole() && request()->routeIs('admin.orders.store')) {
            return;
        }

        try {
            FraudChecker::check($order);
        } catch (\Throwable $e) {
            // Never let the fraud check break a customer's checkout.
            Log::warning('Fraud check failed for order '.$order->order_number.': '.$e->getMessage());
        }
    }
}
