<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Pages\IdeaBoard;
use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Models\IdeaSubmission;
use App\Notifications\IdeaTimelineReviewed;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification as TeamNotification;

class VerifyIdeaTimelineController
{
    public function __invoke(Request $request, IdeaSubmission $idea): RedirectResponse
    {
        Gate::authorize('update', $idea);
        $data = $request->validate(['version' => ['required', 'string', 'size:64']]);
        $verified = DB::transaction(function () use ($data, $idea, $request): bool {
            $idea = IdeaSubmission::lockForUpdate()->findOrFail($idea->getKey());
            Gate::authorize('update', $idea);
            if (! $idea->canVerifyTimeline() || ! hash_equals($idea->timelineVersion(), $data['version'])) {
                return false;
            }

            $details = $idea->details;
            $details['timeline_review'] = array_replace($details['timeline_review'] ?? [], [
                'status' => 'verified',
                'verified_by' => $request->user()->id,
                'verified_at' => now()->toDateTimeString(),
            ]);
            $idea->update(['stage' => 'deal_agreement', 'details' => $details]);
            $idea->messages()->create([
                'kind' => 'decision', 'body' => 'Timeline verified and locked.', 'from_team' => true,
            ]);
            $recipients = $idea->team()->get()->push($idea->user)->filter()->unique('id');
            TeamNotification::sendNow($recipients, new IdeaTimelineReviewed($idea, verified: true));

            return true;
        });

        if ($verified) {
            Notification::make()->success()->title('Timeline verified')->send();
        } else {
            Notification::make()->warning()->title('The timeline changed or is waiting for team verification')->send();
        }

        return redirect($request->boolean('from_board')
            ? IdeaBoard::getUrl()
            : IdeaSubmissionResource::getUrl('view', ['record' => $idea]).'#project-timeline');
    }
}
