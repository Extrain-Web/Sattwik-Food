<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The three admin roles:
 *  - Super Admin: everything (settings & staff are also gated by EnsureUserIsSuperAdmin).
 *  - Admin: the whole shop — catalog, combos, landing pages, FAQ, content, coupons, reports, orders.
 *  - Staff: day-to-day order handling and customer service only (the routes below).
 */
class RestrictStaffRoutes
{
    /** Route names a Staff member may open (wildcards allowed). */
    public const STAFF_ROUTES = [
        'admin.dashboard',
        'admin.orders.index', 'admin.orders.create', 'admin.orders.store', 'admin.orders.show', 'admin.orders.edit',
        'admin.orders.update', 'admin.orders.invoice', 'admin.orders.status', 'admin.orders.payment',
        'admin.orders.payment.verify', 'admin.orders.tracking', 'admin.orders.steadfast.*',
        'admin.abandoned-checkouts.*',
        'admin.courier.*', 'admin.steadfast.track',
        'admin.fraud.*',
        'admin.messages.*',
        'admin.customers.index', 'admin.customers.show', 'admin.customers.update',
    ];

    public static function allows($user, ?string $routeName): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }

        return $routeName !== null && \Illuminate\Support\Str::is(self::STAFF_ROUTES, $routeName);
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::allows($request->user(), $request->route()?->getName())) {
            if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
                abort(403, 'Only an admin can do this.');
            }

            return redirect()->route('admin.dashboard')->with('error', 'এই পেজটা শুধু Admin বা Super Admin খুলতে পারেন।');
        }

        return $next($request);
    }
}
