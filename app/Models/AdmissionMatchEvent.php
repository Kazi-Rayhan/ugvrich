<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One line of the matching audit log. */
class AdmissionMatchEvent extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = [
        'linked_automatically' => 'Linked automatically',
        'linked_manually' => 'Match confirmed',
        'candidate_rejected' => 'Candidate rejected',
        'unlinked' => 'Link removed',
        'remark' => 'Remark added',
        'student_id' => 'Student ID received',
        'eligible' => 'Incentive eligible',
        'rewarded' => 'Reward sent',
        'forced' => 'Verified by hand, reward sent',
        'not_eligible' => 'No longer eligible',
        'reversed' => 'Admission reversed in UGVOS',
    ];

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The audit log cannot be changed.'));
        static::deleting(fn () => throw new LogicException('The audit log cannot be changed.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(AffiliateLead::class, 'affiliate_lead_id');
    }

    public static function record(string $applicationId, string $action, ?int $leadId = null, ?User $user = null, ?string $remarks = null): void
    {
        static::create([
            'ugvos_application_id' => $applicationId,
            'affiliate_lead_id' => $leadId,
            'action' => $action,
            'user_id' => $user?->id,
            'remarks' => $remarks,
        ]);
    }
}
