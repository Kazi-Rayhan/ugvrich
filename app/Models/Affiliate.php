<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** A partner of the Earn with us programmes. The row itself is the affiliate role. */
class Affiliate extends Model
{
    protected $fillable = ['code', 'phone'];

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
