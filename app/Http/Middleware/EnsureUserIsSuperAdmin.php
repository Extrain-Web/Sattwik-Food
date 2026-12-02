<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Site-wide settings and staff management: super admins only.
 * Runs after EnsureUserIsAdmin, so the user is already a signed-in staff member.
 */
class EnsureUserIsSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isSuperAdmin()) {
            if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
                abort(403, 'Only a super admin can do this.');
            }

            return redirect()->route('admin.dashboard')->with('error', 'Only a super admin can open that page.');
        }

        return $next($request);
    }
}
