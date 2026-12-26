<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One PR lead within one synchronization run, and what was found for it. */
class UgvosSyncItem extends Model
{
    /** UGVOS has not been asked yet. */
    public const WAITING = 'waiting';

    /** The lead has no mobile number to look for. */
    public const SKIPPED = 'skipped';

    public const FAILED = 'failed';

    /** The other results are the match statuses of UgvosAdmissionRecord. */
    public const STATUSES = [
        self::FAILED => 'Failed',
        self::SKIPPED => 'Skipped',
        self::WAITING => 'Waiting',
    ] + UgvosAdmissionRecord::MATCH_STATUSES;

    protected $guarded = ['id'];

    protected $casts = ['lead_date' => 'date'];

    public function log(): BelongsTo
    {
        return $this->belongsTo(UgvosSyncLog::class, 'ugvos_sync_log_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(AffiliateLead::class, 'affiliate_lead_id');
    }
}
