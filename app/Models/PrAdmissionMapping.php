<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The one PR lead an admission is credited to. Sync updates its student ID, never its lead. */
class PrAdmissionMapping extends Model
{
    public const EXACT = 'exact';

    public const MANUAL = 'manual';

    /** Linked by the matching rules, or confirmed by a person. */
    public const AUTOMATIC = 'automatic';

    public const VERIFIED = 'verified';

    /** Linked; a condition is still missing. */
    public const ATTRIBUTED = 'attributed';

    /** Every condition is met: the lead can be verified and rewarded under PR leads. */
    public const ELIGIBLE = 'eligible';

    /** The admission was rejected, cancelled or removed after it was linked. */
    public const ATTENTION = 'attention';

    protected $guarded = ['id'];

    protected $casts = ['verified_at' => 'datetime'];

    /** A key of AffiliateLead::REWARD_STATUSES. */
    public function rewardStatus(): string
    {
        return $this->lead->setRelation('admissionMapping', $this)->rewardStatus();
    }

    /** The links whose reward stands there: "incomplete", "ready", "sent" or "reversed". */
    public function scopeWithRewardStatus(Builder $query, string $status): Builder
    {
        if ($status === 'sent') {
            return $query->whereHas('lead', fn (Builder $lead) => $lead->where('status', AffiliateLead::PAID));
        }

        return $query->whereHas('lead', fn (Builder $lead) => $lead->whereIn('status', AffiliateLead::OPEN))
            ->where('attribution_status', ['incomplete' => self::ATTRIBUTED, 'ready' => self::ELIGIBLE, 'reversed' => self::ATTENTION][$status]);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(AffiliateLead::class, 'affiliate_lead_id');
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(UgvosAdmissionRecord::class, 'ugvos_application_id', 'ugvos_application_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
