<?php

namespace App\Http\Middleware;

use App\Services\InnovatorIdeaTeam;
use App\Support\Site;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class RequireIdeaSupervisor
{
    public function __construct(
        private Site $site,
        private InnovatorIdeaTeam $teams,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->canLeadInnovatorIdea()
            || (! $request->boolean('wizard') && $user->innovatorMembership?->team_role !== 'leader')
            || ! $this->site->ideasOpen()) {
            return $next($request);
        }

        $key = InnovatorIdeaTeam::PENDING_SUPERVISORS.'.'.$user->id;
        try {
            $input = $request->boolean('wizard')
                ? [
                    'supervisor_ids' => $request->session()->get($key),
                    'team_member_ids' => $request->session()->get(InnovatorIdeaTeam::PENDING_MEMBERS.'.'.$user->id),
                ]
                : $request->validate(['supervisor_ids' => ['required', 'string', 'max:800']], [
                    'supervisor_ids.required' => __('innovator.membership.supervisor_required'),
                ]);

            $roster = $this->teams->resolveSubmissionTeam($input, $user);
        } catch (ValidationException $exception) {
            if ($request->boolean('wizard')) {
                $request->session()->forget([$key, InnovatorIdeaTeam::PENDING_MEMBERS.'.'.$user->id]);
            }

            $request->merge($input ?? []);
            throw $exception->redirectTo(route('innovator.ideas.supervisors'));
        }

        $request->attributes->set(self::class, $roster);

        return $next($request);
    }
}
