<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictPublicDemo
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('app.public_demo')) {
            abort_unless($request->routeIs(
                'home', 'login', 'login.store', 'logout', 'dashboard',
                'products.index', 'products.show', 'categories.index', 'categories.show',
                'customers.index', 'customers.show', 'sales.index', 'sales.show', 'stock-movements.index'
            ), 403);
            if ($request->user() && ! $request->routeIs('logout')) {
                abort_unless($request->user()->isDemoStaff(), 403);
            }
        }

        return $next($request);
    }
}
