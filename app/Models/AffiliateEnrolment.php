<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An affiliate's place in one programme, approved by the Affiliate Management Cell. */
class AffiliateEnrolment extends Model
{
    /** Refer consultancy and service work to UGV RICH. */
    public const PARTNERSHIP = 'partnership';

    /** Refer prospective students to the University. */
    public const AMBASSADOR = 'ambassador';

    /** The slug of every programme a partner may join, in page order (never a group). */
    public static function programmes(): array
    {
        return AffiliateProgramme::joinable()->pluck('slug')->all();
    }

    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const DECLINED = 'declined';

    protected $fillable = ['programme', 'status', 'approved_at'];

    protected $casts = ['approved_at' => 'datetime'];

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    /** The programme row; the programme column holds its slug. */
    public function programmeRecord(): BelongsTo
    {
        return $this->belongsTo(AffiliateProgramme::class, 'programme', 'slug');
    }
}
