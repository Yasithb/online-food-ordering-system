<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cart, checkout, orders and profile belong to customer accounts.
 * Administrators are sent to their dashboard instead.
 */
class EnsureUserIsCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isCustomer()) {
            if ($request->expectsJson()) {
                abort(403, 'This action is only available to customer accounts.');
            }

            return redirect()->route('admin.dashboard')
                ->with('info', 'Shopping features are only available to customer accounts.');
        }

        return $next($request);
    }
}
