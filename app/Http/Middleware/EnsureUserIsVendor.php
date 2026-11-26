<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsVendor
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (setting('marketplace_enabled') !== '1' || ! $request->user()?->vendor?->isApproved()) {
            return redirect()->route('sell');
        }

        return $next($request);
    }
}
