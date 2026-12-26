<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Why an admission needs a person, the leads to choose from, and what was decided. */
class AdmissionMatchReview extends Model
{
    public const PENDING = 'pending';

    public const RESOLVED = 'resolved';

    /** Nothing is left to choose from: the candidates were rejected or no longer match. */
    public const CLOSED = 'closed';

    public const REASONS = [
        'medium' => 'The phone and name match, but the father’s name differs or is not known.',
        'low' => 'Only part of the details match.',
        'several_leads' => 'More than one PR lead matches this applicant.',
        'lead_taken' => 'The matching lead is already linked to another admission.',
        'duplicate_application' => 'The same person has another application in UGVOS.',
        'no_submission_date' => 'UGVOS has no submission date, so the lead cannot be shown to be earlier.',
        'pr_blocked' => 'The PR who sent the matching lead is blocked.',
        'after_rejection' => 'Another lead was rejected for this admission, so this one needs confirming.',
        'unlinked' => 'An earlier link was removed.',
    ];

    protected $guarded = ['id'];

    protected $casts = ['candidate_lead_ids' => 'array', 'rejected_lead_ids' => 'array', 'reviewed_at' => 'datetime'];

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
