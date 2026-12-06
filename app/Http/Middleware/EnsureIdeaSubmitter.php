<?php

namespace App\Http\Middleware;

use App\Services\InnovatorIdeaTeam;
use App\Support\Site;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIdeaSubmitter
{
    public function __construct(private Site $site) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->setIntendedUrl(route('ideas.create'))->route('login');
        }

        if ($this->site->ideasOpen() && ! $user->canSuperviseInnovatorIdea()
            && ! $request->session()->has(InnovatorIdeaTeam::PENDING_SUPERVISORS.'.'.$user->id)) {
            return redirect()->route('innovator.ideas.supervisors');
        }

        return $next($request);
    }
}
