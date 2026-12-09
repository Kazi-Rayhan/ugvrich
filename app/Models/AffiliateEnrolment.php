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

    /** Every programme key, in page order, from config/affiliate.php. */
    public static function programmes(): array
    {
        return array_keys(config('affiliate.programmes', []));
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
}
