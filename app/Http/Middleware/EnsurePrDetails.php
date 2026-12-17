<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A PR whose details are missing (ID, date of birth, address, bKash or Nagad
 * number, the terms) is sent to the profile to complete them first. The page
 * they asked for is remembered, so saving the profile takes them on to it.
 */
class EnsurePrDetails
{
    public function handle(Request $request, Closure $next): Response
    {
        $affiliate = $request->user()?->affiliate;

        if ($affiliate && ! $affiliate->isComplete()) {
            $to = route('affiliate.profile');
            // Keep a message meant for the page they asked for ("Your partner account is ready").
            $request->session()->reflash();

            // Remember only a page to come back to, never a form post.
            return ($request->isMethod('GET') ? redirect()->guest($to) : redirect($to))
                ->with('pr_required', true);
        }

        return $next($request);
    }
}
