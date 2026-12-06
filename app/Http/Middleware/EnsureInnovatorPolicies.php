<?php

namespace App\Http\Middleware;

use App\Models\InnovatorRegistrationPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInnovatorPolicies
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->requiresInnovatorPolicySignature()) {
            return $next($request);
        }

        $policies = InnovatorRegistrationPolicy::current();
        if ($policies->isNotEmpty() && ! $user->innovatorPolicySignatures()
            ->where('version', InnovatorRegistrationPolicy::version($policies))->exists()) {
            return redirect()->route('innovator.policies.show');
        }

        return $next($request);
    }
}
