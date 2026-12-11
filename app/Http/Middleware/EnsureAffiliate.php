<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The affiliate dashboard is for accounts with the affiliate role; anyone else is sent to join. */
class EnsureAffiliate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->affiliate) {
            return redirect()->route('affiliate.join');
        }

        return $next($request);
    }
}
