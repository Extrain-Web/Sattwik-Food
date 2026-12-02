<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Only verified (approved) wholesale customers may use the wholesale cart, checkout and orders. */
class EnsureUserIsWholesaler
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return redirect()->guest(route('wholesale.login'));
        }

        if (! $request->user()->isWholesaler()) {
            return redirect()->route('wholesale')
                ->with('wholesale_error', 'Only verified wholesale customers can order wholesale products.');
        }

        return $next($request);
    }
}
