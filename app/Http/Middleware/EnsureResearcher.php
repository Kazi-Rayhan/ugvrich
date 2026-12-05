<?php

namespace App\Http\Middleware;

use App\Support\RoleRedirector;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Researcher Portal is for researchers.
 *
 * A signed-out visitor is sent to sign in; a signed-in member of staff is sent
 * to the panel, which is their equivalent, rather than being shown an error.
 */
class EnsureResearcher
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $openingProposal = $request->routeIs('researcher.proposals.create', 'en.researcher.proposals.create');

        if (! $user) {
            if ($openingProposal) {
                return redirect()->guest(route('login'));
            }

            return response()->view('researcher.auth.login');
        }

        if (! $user->isResearcher()) {
            if ($openingProposal) {
                return redirect()->route('researcher.register.account');
            }

            return redirect(RoleRedirector::pathFor($user));
        }

        return $next($request);
    }
}
