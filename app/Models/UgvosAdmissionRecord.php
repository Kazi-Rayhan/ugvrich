<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** RICH's copy of a UGVOS admission application, and where its match with a PR lead stands. */
class UgvosAdmissionRecord extends Model
{
    public const UNMATCHED = 'unmatched';

    /** One or more leads look right, but a person has to decide. */
    public const PENDING = 'pending';

    public const CONFLICT = 'conflict';

    public const MATCHED = 'matched';

    public const MATCH_STATUSES = [
        self::MATCHED => 'Matched',
        self::PENDING => 'Pending verification',
        self::CONFLICT => 'Conflict',
        self::UNMATCHED => 'Unmatched',
    ];

    public const APPLICATION_STATUSES = ['pending', 'approved', 'rejected', 'cancelled'];

    protected $guarded = ['id'];

    protected $casts = [
        'first_installment_paid' => 'boolean',
        'submitted_at' => 'datetime',
        'admitted_on' => 'date',
        'source_updated_at' => 'datetime',
        'last_synced_at' => 'datetime',
        'missing_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    public function mapping(): HasOne
    {
        return $this->hasOne(PrAdmissionMapping::class, 'ugvos_application_id', 'ugvos_application_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(AdmissionMatchReview::class, 'ugvos_application_id', 'ugvos_application_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(AdmissionMatchEvent::class, 'ugvos_application_id', 'ugvos_application_id')->latest('id');
    }

    /** Rejected, cancelled, or no longer in UGVOS. */
    public function isStopped(): bool
    {
        return $this->missing_at !== null || in_array($this->application_status, ['rejected', 'cancelled'], true);
    }
}
