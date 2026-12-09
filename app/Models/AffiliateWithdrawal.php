<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A partner's request to move wallet money to bKash or a bank account. */
class AffiliateWithdrawal extends Model
{
    public const PROCESSING = 'processing';
    public const PAID = 'paid';
    public const REJECTED = 'rejected';

    public const STATUSES = [self::PROCESSING, self::PAID, self::REJECTED];

    public const BKASH = 'bkash';
    public const BANK = 'bank';

    protected $fillable = ['amount_minor', 'method', 'destination', 'status', 'note', 'request_key', 'paid_at'];

    protected $hidden = ['destination', 'request_key'];

    protected $casts = [
        'amount_minor' => 'integer',
        'destination' => 'encrypted:array',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $withdrawal) {
            if ($withdrawal->status === self::PAID) {
                $withdrawal->paid_at ??= now();
            }
        });
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    /** The account, masked to its last digits, for lists. */
    public function destinationLabel(): string
    {
        $d = $this->destination ?? [];
        $number = (string) ($d['number'] ?? $d['account_number'] ?? '');

        return trim(($d['bank'] ?? '').' '.(strlen($number) > 4 ? '••'.substr($number, -4) : $number));
    }
}
