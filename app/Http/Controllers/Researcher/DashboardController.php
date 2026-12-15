<?php

namespace App\Http\Controllers\Researcher;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ResearchManuscript;
use App\Models\ResearchProposal;
use App\Models\ResearchReview;
use Illuminate\Http\Request;

/** The portal's front page: where everything stands, and what to do next. */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $profile = $user->profile();

        $proposals = ResearchProposal::ownedBy($user);

        return view('researcher.dashboard', [
            'profile' => $profile,
            'completion' => $profile->completion(),
            'checklist' => $profile->checklist(),
            'proposals' => (clone $proposals)->latest()->take(5)->get(),
            'counts' => [
                'proposals' => $proposals->count(),
                'projects' => Project::where('user_id', $user->id)->count(),
                'papers' => ResearchManuscript::ownedBy($user)->count(),
            ],
            'activity' => ResearchReview::whereHasMorph('reviewable', ResearchProposal::class,
                fn ($query) => $query->ownedBy($user)
            )->latest()->take(6)->get(),
        ]);
    }
}
