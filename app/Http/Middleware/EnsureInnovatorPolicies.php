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
        if (! $user?->isInnovator() || $request->routeIs('innovator.policies.*', 'en.innovator.policies.*')) {
            return $next($request);
        }

        if ($user->canSubmitInnovatorIdea()) {
            $policies = InnovatorRegistrationPolicy::current();
            if ($policies->isNotEmpty() && ! $user->innovatorPolicySignatures()
                ->where('version', InnovatorRegistrationPolicy::version($policies))->exists()) {
                return redirect()->route('innovator.policies.show');
            }
        } elseif ($user->innovatorMembership?->policy_review_required && InnovatorRegistrationPolicy::query()->exists()) {
            return redirect()->route('innovator.policies.show');
        }

        return $next($request);
    }
}
