<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Pages\IdeaBoard;
use App\Models\IdeaSubmission;
use App\Notifications\IdeaApproved;
use App\Services\IdeaApproval;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification as TeamNotification;

class IdeaAgreementController
{
    public function moveToProjectPhases(IdeaSubmission $idea, IdeaApproval $approval): RedirectResponse
    {
        Gate::authorize('update', $idea);
        $moved = DB::transaction(function () use ($idea, $approval): bool {
            $idea = IdeaSubmission::lockForUpdate()->findOrFail($idea->getKey());
            Gate::authorize('update', $idea);
            if ($idea->boardStage() !== 'evaluation' || ! in_array($idea->status, ['new', 'in_review'], true)) {
                return false;
            }

            $approval->approve($idea);

            return true;
        });

        if ($moved) {
            Notification::make()->success()->title('Idea moved to Project phases')->send();
        } else {
            Notification::make()->warning()->title('This idea is no longer in First check')->send();
        }

        return redirect(IdeaBoard::getUrl());
    }

    public function show(IdeaSubmission $idea): View
    {
        Gate::authorize('view', $idea);
        abort_unless($idea->boardStage() === 'deal_agreement', 404);

        return view('filament.idea-agreement-print', ['idea' => $idea, 'boardUrl' => IdeaBoard::getUrl()]);
    }

    public function recordSigned(Request $request, IdeaSubmission $idea): RedirectResponse
    {
        Gate::authorize('update', $idea);
        $request->validate(['signed' => ['accepted']]);

        $recorded = DB::transaction(function () use ($idea): bool {
            $idea = IdeaSubmission::lockForUpdate()->findOrFail($idea->getKey());
            Gate::authorize('update', $idea);
            abort_unless($idea->isApproved(), 403);
            if ($idea->hasTimelineAccess()) {
                return false;
            }
            abort_unless($idea->timelineReviewStatus() === 'verified', 403);

            $idea->update([
                'stage' => 'deal_agreement',
                'details' => array_replace($idea->details ?? [], ['agreement_signed_at' => now()->toDateTimeString()]),
            ]);
            $idea->messages()->create(['body' => 'Signed agreement recorded. Phase completion is now available.', 'kind' => 'decision', 'from_team' => true]);
            $recipients = $idea->team()->get()->push($idea->user)->filter()->unique('id');
            TeamNotification::sendNow($recipients, new IdeaApproved($idea, agreementSigned: true));

            return true;
        });

        Notification::make()->success()->title($recorded ? 'Signed agreement recorded' : 'Agreement already recorded as signed')->send();

        return redirect(IdeaBoard::getUrl());
    }
}
