<?php

namespace App\Http\Middleware;

use App\Models\InnovationExpertApplication;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInnovationExpert
{
    public function handle(Request $request, Closure $next): Response
    {
        $application = InnovationExpertApplication::with('engagement')->where('user_id', $request->user()->id)
            ->where('status', 'approved')->latest('id')->firstOrFail();
        $request->attributes->set(InnovationExpertApplication::class, $application);

        return $next($request);
    }
}
