<?php

namespace App\Models;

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

    /** Linked; the admission or its payment is not final yet. */
    public const ATTRIBUTED = 'attributed';

    /** Every condition is met: the lead can be verified and rewarded under PR leads. */
    public const ELIGIBLE = 'eligible';

    /** The admission was rejected, cancelled or removed after it was linked. */
    public const ATTENTION = 'attention';

    public const ATTRIBUTION_STATUSES = [
        self::ATTRIBUTED => 'Admission not complete',
        self::ELIGIBLE => 'Incentive eligible',
        self::ATTENTION => 'Admission reversed',
    ];

    protected $guarded = ['id'];

    protected $casts = ['verified_at' => 'datetime'];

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
