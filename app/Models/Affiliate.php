<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** A partner of the Earn with us programmes. The row itself is the affiliate role. */
class Affiliate extends Model
{
    /** Who a PR is (proposal 6.1); each proves it with a different ID. */
    public const STUDENT = 'student';

    public const STAFF = 'staff';

    public const OUTSIDER = 'outsider';

    public const TYPES = [self::STUDENT, self::STAFF, self::OUTSIDER];

    /** Where payouts go: a mobile wallet in the PR's own name. */
    public const PAYOUT_METHODS = [AffiliateWithdrawal::BKASH, AffiliateWithdrawal::NAGAD];

    /** The youngest a PR may be. */
    public const MINIMUM_AGE = 18;

    protected $fillable = [
        'code', 'phone', 'participant_type', 'identity_number', 'date_of_birth', 'address',
        'payout_method', 'payout_number', 'agreed_at', 'verified_at', 'verified_by', 'blocked_at', 'block_reason',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'agreed_at' => 'datetime',
        'verified_at' => 'datetime',
        'blocked_at' => 'datetime',
    ];

    /** Every detail the sign-up asks for is in, and the terms are agreed: leads may be sent. */
    public function isComplete(): bool
    {
        return filled($this->phone) && in_array($this->participant_type, self::TYPES, true) && filled($this->identity_number)
            && $this->date_of_birth !== null && filled($this->address)
            && in_array($this->payout_method, self::PAYOUT_METHODS, true) && filled($this->payout_number)
            && $this->agreed_at !== null;
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null && ! $this->isBlocked();
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    /**
     * Whether a payout above the mobile limit may go to a bank account: only
     * for PR Partnership earnings. Admission Ambassador rewards are paid to
     * bKash or Nagad alone (proposal 6.4), in parts if need be.
     */
    public function mayUseBank(): bool
    {
        return $this->leads()->where('status', AffiliateLead::PAID)
            ->whereNotIn('programme', AffiliateProgramme::admissionSlugs())->exists();
    }

    /** Why this PR cannot send leads or join a programme, or null when they can. */
    public function cannotSendReason(): ?string
    {
        return match (true) {
            $this->isBlocked() => trim(__('affiliate.pr.blocked').' '.$this->block_reason),
            ! $this->isComplete() => __('affiliate.pr.incomplete'),
            default => null,
        };
    }

    /** "Verified", "Waiting for verification" or "Blocked", for the partner and for staff. */
    public function verificationLabel(): string
    {
        return __('affiliate.pr.state.'.match (true) {
            $this->isBlocked() => 'blocked',
            $this->verified_at !== null => 'verified',
            default => 'waiting',
        });
    }

    /** The PR's ID document, named for their participant type. */
    public function identityLabel(): string
    {
        return __('affiliate.pr.identity.'.($this->participant_type ?? self::OUTSIDER));
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(AffiliateEnrolment::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(AffiliateLead::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(AffiliateWithdrawal::class);
    }

    /** Rewards that have reached the wallet, in poisha. */
    public function earnedMinor(): int
    {
        return (int) $this->leads()->where('status', AffiliateLead::PAID)->sum('reward_minor');
    }

    /** What can still be withdrawn: paid rewards less every withdrawal not rejected. */
    public function balanceMinor(): int
    {
        $out = (int) $this->withdrawals()->where('status', '!=', AffiliateWithdrawal::REJECTED)->sum('amount_minor');

        return max(0, $this->earnedMinor() - $out);
    }

    public function hasJoined(string $programme): bool
    {
        return $this->enrolments->contains(fn ($e) => $e->programme === $programme && $e->status !== AffiliateEnrolment::DECLINED);
    }

    public function enrolmentIn(string $programme): ?AffiliateEnrolment
    {
        return $this->enrolments->firstWhere('programme', $programme);
    }

    /** Gives an account the affiliate role, once. */
    public static function enrol(User $user, ?string $phone = null): self
    {
        return $user->affiliate()->firstOrCreate([], [
            'code' => self::newCode(),
            'phone' => $phone,
        ]);
    }

    /** Whole taka with thousands separators, in Bangla digits on the Bangla site: 12,500 or ১২,৫০০. */
    public static function taka(int $minor): string
    {
        $text = number_format(intdiv($minor, 100) + ($minor % 100 >= 50 ? 1 : 0));

        return app()->getLocale() === 'bn' ? strtr($text, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']) : $text;
    }

    /** Latin digits as Bangla ones on Bangla pages. */
    public static function digits(string $text): string
    {
        return app()->getLocale() === 'bn' ? strtr($text, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']) : $text;
    }

    /** "21 December 2026" or "২১ ডিসেম্বর ২০২৬". */
    public static function date(\DateTimeInterface $day): string
    {
        return self::digits(Carbon::instance($day)->locale(app()->getLocale())->translatedFormat('j F Y'));
    }

    /** "BDT 12,500" or "১২,৫০০ টাকা". */
    public static function money(int $minor): string
    {
        return app()->getLocale() === 'bn' ? self::taka($minor).' টাকা' : 'BDT '.self::taka($minor);
    }

    public static function newCode(): string
    {
        do {
            $code = 'UGV-'.Str::upper(Str::random(6));
        } while (self::where('code', $code)->exists());

        return $code;
    }
}
