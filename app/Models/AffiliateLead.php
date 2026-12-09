<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A student or client an affiliate partner refers, and where it stands. */
class AffiliateLead extends Model
{
    public const PENDING = 'pending';
    public const REVIEW = 'review';
    public const CONFIRMED = 'confirmed';
    public const PAID = 'paid';
    public const NOT_CONFIRMED = 'not_confirmed';

    /** In the order a lead moves through them; not confirmed ends it. */
    public const STATUSES = [self::PENDING, self::REVIEW, self::CONFIRMED, self::PAID, self::NOT_CONFIRMED];

    protected $fillable = ['programme', 'name', 'phone', 'interest', 'expected_on', 'status', 'reason', 'reward_minor', 'confirmed_at', 'paid_at'];

    protected $casts = [
        'expected_on' => 'date',
        'reward_minor' => 'integer',
        'confirmed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Keep the dates in step with the status, whoever changes it.
        static::saving(function (self $lead) {
            if (in_array($lead->status, [self::CONFIRMED, self::PAID], true)) {
                $lead->confirmed_at ??= now();
            }
            if ($lead->status === self::PAID) {
                $lead->paid_at ??= now();
            }
        });
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    /** The programme row; the programme column holds its slug. */
    public function programmeRecord(): BelongsTo
    {
        return $this->belongsTo(AffiliateProgramme::class, 'programme', 'slug');
    }

    /** The programme's short name, or the stored slug if the programme is gone. */
    public function programmeName(): string
    {
        return $this->programmeRecord?->shortName() ?? $this->programme;
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/u', trim($this->name)) ?: [];

        return mb_strtoupper(collect($words)->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    }
}
