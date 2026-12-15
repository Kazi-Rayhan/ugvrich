<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A partner's request to move wallet money out. Small amounts go to a mobile
 * banking account (the bKash or Nagad number in the PR's details), larger ones
 * to a bank account where allowed; the
 * line between them is config('affiliate.withdrawal.mobile_max_minor').
 */
class AffiliateWithdrawal extends Model
{
    public const PROCESSING = 'processing';

    public const PAID = 'paid';

    public const REJECTED = 'rejected';

    public const STATUSES = [self::PROCESSING, self::PAID, self::REJECTED];

    public const BKASH = 'bkash';

    public const NAGAD = 'nagad';

    public const ROCKET = 'rocket';

    public const BANK = 'bank';

    /** Mobile banking services; Rocket stays only to label older requests. */
    public const MOBILE = [self::BKASH, self::NAGAD, self::ROCKET];

    public const LABELS = [self::BKASH => 'bKash', self::NAGAD => 'Nagad', self::ROCKET => 'Rocket', self::BANK => 'Bank'];

    /** Accounts pays a redemption within this many days of the request (proposal 6.4). */
    public const PAY_DAYS = 7;

    protected $fillable = ['amount_minor', 'method', 'destination', 'status', 'note', 'request_key', 'paid_at', 'certified_at', 'certified_by', 'paid_by'];

    protected $hidden = ['destination', 'request_key'];

    protected $casts = [
        'amount_minor' => 'integer',
        'destination' => 'encrypted:array',
        'paid_at' => 'datetime',
        'certified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $withdrawal) {
            if ($withdrawal->status === self::PAID) {
                $withdrawal->paid_at ??= now();
            }
        });
    }

    public static function minimumMinor(): int
    {
        return (int) config('affiliate.withdrawal.minimum_minor', 10000);
    }

    /** The largest amount that may go to mobile banking; anything above goes to a bank. */
    public static function mobileMaxMinor(): int
    {
        return (int) config('affiliate.withdrawal.mobile_max_minor', 1000000);
    }

    /** Whether an amount goes to mobile banking (true) or a bank account (false). */
    public static function isMobileAmount(int $minor): bool
    {
        return $minor <= self::mobileMaxMinor();
    }

    /** The Director has certified it for payment. */
    public function isCertified(): bool
    {
        return $this->certified_at !== null;
    }

    /** The day Accounts should have paid it by. */
    public function payBy(): Carbon
    {
        return $this->created_at->copy()->addDays(self::PAY_DAYS);
    }

    public function isPayOverdue(): bool
    {
        return $this->status === self::PROCESSING && $this->payBy()->isPast();
    }

    /** requested, certified, paid or rejected: the redemption stage the PR sees. */
    public function stage(): string
    {
        return match (true) {
            $this->status === self::PROCESSING => $this->isCertified() ? 'certified' : 'requested',
            default => $this->status,
        };
    }

    public function certifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'certified_by');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function isMobile(): bool
    {
        return in_array($this->method, self::MOBILE, true);
    }

    public function methodLabel(): string
    {
        return self::LABELS[$this->method] ?? $this->method;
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

        $where = $this->isMobile() ? $this->methodLabel() : ($d['bank'] ?? '');

        return trim($where.' '.(strlen($number) > 4 ? '••'.substr($number, -4) : $number));
    }
}
