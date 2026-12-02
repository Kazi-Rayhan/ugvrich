<?php

namespace App\Services;

use App\Models\IdeaSubmission;
use App\Notifications\IdeaApproved;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class IdeaApproval
{
    public function approve(IdeaSubmission $record, array $data = []): void
    {
        DB::transaction(function () use ($record, $data): void {
            $idea = IdeaSubmission::lockForUpdate()->findOrFail($record->getKey());

            if ($idea->isApproved()) {
                unset($data['status']);
                if ($data !== []) {
                    $idea->update($data);
                }

                return;
            }

            if (! $idea->canBeApproved()) {
                throw ValidationException::withMessages(['data.status' => 'This idea is no longer eligible for approval.']);
            }

            $idea->fill($data);
            $idea->status = 'primary_selected';
            $idea->stage = filled($idea->details['agreement_signed_at'] ?? null) ? 'delivery' : 'deal_agreement';
            $idea->reviewed_at = now();
            $idea->save();

            $idea->messages()->create(['body' => 'Approved. Agreement signing is the next step.', 'kind' => 'decision', 'from_team' => true]);
            $recipients = $idea->team()->get()->push($idea->user)->filter()->unique('id');
            Notification::sendNow($recipients, new IdeaApproved($idea));
        });
    }
}
