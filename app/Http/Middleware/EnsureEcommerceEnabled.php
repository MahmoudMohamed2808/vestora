<?php

namespace App\Http\Middleware;

use App\Facades\Addons;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEcommerceEnabled
{
    /**
     * The whole storefront and customer account area only exists with the add-on.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Addons::enabled('ecommerce')) {
            if ($request->expectsJson()) {
                abort(404);
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
