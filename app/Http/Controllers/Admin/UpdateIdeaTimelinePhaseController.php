<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Models\IdeaSubmission;
use App\Notifications\IdeaTimelineReviewed;
use App\Support\Money;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification as TeamNotification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UpdateIdeaTimelinePhaseController
{
    public function __invoke(Request $request, IdeaSubmission $idea, int $index): RedirectResponse
    {
        Gate::authorize('update', $idea);
        $viewUrl = IdeaSubmissionResource::getUrl('view', ['record' => $idea]);

        try {
            $data = $request->validate([
                'version' => ['required', 'string', 'size:64'],
                'title' => ['required', 'string', 'max:100'],
                'start_date' => ['required', 'date_format:Y-m-d'],
                'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
                'milestone' => ['nullable', 'string', 'max:500'],
                'amount' => ['nullable', 'regex:/\A[0-9]{1,12}(?:\.[0-9]{1,2})?\z/'],
                'amount_description' => ['nullable', 'string', 'max:500'],
            ]);
        } catch (ValidationException $exception) {
            return redirect($viewUrl.'?edit_timeline_phase='.$index.'#project-timeline')
                ->withErrors($exception->errors(), 'timelinePhase')->withInput();
        }

        $changed = DB::transaction(function () use ($idea, $data, $index): ?bool {
            $idea = IdeaSubmission::lockForUpdate()->findOrFail($idea->getKey());
            Gate::authorize('update', $idea);
            $phases = $idea->timelinePhases();
            abort_unless($idea->isApproved() && isset($phases[$index]), 403);
            if (! hash_equals($idea->timelineVersion(), $data['version'])) {
                return null;
            }

            unset($data['version']);
            $optional = ['milestone' => null, 'amount' => null, 'amount_description' => null];
            $data += $optional;
            if (isset($data['amount'])) {
                $data['amount'] = Money::fromMinor(Money::toMinor($data['amount']));
            }
            if (($phases[$index] + $optional) == $data) {
                return false;
            }

            $phases[$index] = $data;
            $idea->update(['stage' => $idea->hasTimelineAccess() ? 'deal_agreement' : 'delivery', 'details' => array_replace($idea->details, [
                'timeline_phases' => $phases,
                'timeline_review' => ['status' => 'awaiting_team', 'revision' => (string) Str::uuid()],
            ])]);
            $idea->messages()->create([
                'kind' => 'decision', 'body' => 'Phase revised. Team confirmation requested.', 'from_team' => true,
            ]);
            $recipients = $idea->team()->get()->push($idea->user)->filter()->unique('id');
            TeamNotification::sendNow($recipients, new IdeaTimelineReviewed($idea));

            return true;
        });

        if ($changed === null) {
            return redirect($viewUrl.'?edit_timeline_phase='.$index.'#project-timeline')
                ->withErrors(['version' => 'The timeline changed while you were editing. Review the latest values before saving.'], 'timelinePhase');
        }

        Notification::make()->success()->title($changed ? 'Phase saved and team notified' : 'No phase changes to save')->send();

        return redirect($viewUrl.'#project-timeline');
    }
}
