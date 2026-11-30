<?php

namespace App\Http\Middleware;

use App\Models\InnovationExpertApplication;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInnovationExpertAgreementSigned
{
    public function handle(Request $request, Closure $next): Response
    {
        $engagement = $request->attributes->get(InnovationExpertApplication::class)->engagement;
        if ($engagement && ! $engagement->signed_at && in_array($request->route('section'), ['requests', 'reviews', 'projects'], true)) {
            return redirect()->route('innovation.experts.section', 'agreements')->with('saved', __('innovation_expert.agreement_required'));
        }

        return $next($request);
    }
}
