<?php

namespace App\Services;

use App\Models\InnovationExpertApplication;
use App\Models\InnovationExpertPolicy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InnovationExpertEngagements
{
    public function assign(InnovationExpertApplication $record, User $assigner, int $policyId): void
    {
        abort_unless($assigner->isAdmin(), 403);

        DB::transaction(function () use ($record, $assigner, $policyId) {
            $application = InnovationExpertApplication::lockForUpdate()->findOrFail($record->id);
            if ($application->status !== 'approved' || ! $application->user_id || $application->engagement?->signed_at) {
                throw ValidationException::withMessages(['policy_id' => 'Only approved experts with an unsigned agreement can be assigned a policy.']);
            }

            $policy = InnovationExpertPolicy::findOrFail($policyId);
            $application->engagement()->updateOrCreate([], [
                'assigned_by' => $assigner->id,
                'version' => (string) Str::ulid(),
                'terms' => $policy->only(['id', 'title', 'title_bn', 'sections']),
            ]);
        });
    }
}
