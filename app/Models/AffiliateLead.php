<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/** A student or client an affiliate partner refers, and where it stands. */
class AffiliateLead extends Model
{
    public const PENDING = 'pending';

    public const REVIEW = 'review';

    public const CONFIRMED = 'confirmed';

    public const PAID = 'paid';

    public const NOT_CONFIRMED = 'not_confirmed';

    /** The Admission Office has matched the lead to a final admission; RICH verifies it next. */
    public const ADMITTED = 'admitted';

    /** The admission was cancelled or withdrawn within 30 days: no points, any reward taken back. */
    public const CANCELLED = 'cancelled';

    /** In the order a lead moves through them; not confirmed and cancelled end it. */
    public const STATUSES = [self::PENDING, self::REVIEW, self::ADMITTED, self::CONFIRMED, self::PAID, self::NOT_CONFIRMED, self::CANCELLED];

    /** The statuses that carry a confirmation date (the admission or deal date). */
    public const DATED = [self::ADMITTED, self::CONFIRMED, self::PAID, self::CANCELLED];

    /** Still waiting on someone: the office, RICH, or the reward. */
    public const OPEN = [self::PENDING, self::REVIEW, self::ADMITTED, self::CONFIRMED];

    /** RICH verifies a confirmed admission within this many days (proposal 6.3). */
    public const VERIFY_DAYS = 7;

    /** A lead counts only if it was registered at least this many days before the admission. */
    public const DAYS_BEFORE_ADMISSION = 1;

    /** And at least this many hours before the application in UGVOS, for programmes whose admissions are there. */
    public const HOURS_BEFORE_APPLICATION = 12;

    /** An admission cancelled within this many days earns nothing (proposal 4.ঙ). */
    public const CANCEL_DAYS = 30;

    /** Where the reward stands, in words. The wallet counts the leads whose reward is sent. */
    public const REWARD_STATUSES = [
        'unmatched' => 'Not matched yet',
        'incomplete' => 'Admission not complete',
        'ready' => 'Ready to verify',
        'sent' => 'Sent',
        'reversed' => 'Admission reversed',
        'stopped' => 'Not given',
    ];

    protected $fillable = [
        'programme', 'name', 'phone', 'phone_key', 'interest', 'level', 'points', 'expected_on', 'answers', 'status', 'reason',
        'reward_minor', 'confirmed_on', 'admitted_at', 'admitted_by', 'confirmed_at', 'verified_by', 'paid_at', 'cancelled_at',
    ];

    protected $casts = [
        'expected_on' => 'date',
        'answers' => 'array',
        'confirmed_on' => 'date',
        'reward_minor' => 'integer',
        'points' => 'integer',
        'confirmed_at' => 'datetime',
        'paid_at' => 'datetime',
        'admitted_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $lead) {
            if ($lead->isDirty('phone') || $lead->phone_key === null) {
                $lead->phone_key = static::phoneKey($lead->phone);
            }
        });

        // A reference to quote to the office: LD-261221-0042, the day it was sent and its number.
        static::created(function (self $lead) {
            $lead->reference ??= 'LD-'.$lead->created_at->format('ymd').'-'.str_pad((string) $lead->id, 4, '0', STR_PAD_LEFT);
            $lead->saveQuietly();
        });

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

    /** The UGVOS admission this lead is credited with. */
    public function admissionMapping(): HasOne
    {
        return $this->hasOne(PrAdmissionMapping::class);
    }

    /** Whether the lead's admission is in UGVOS, so that it must be matched there first. */
    public function isFromUgvos(): bool
    {
        return in_array($this->programme, config('ugvos.programmes'), true);
    }

    /** A key of REWARD_STATUSES. */
    public function rewardStatus(): string
    {
        return match (true) {
            $this->status === self::PAID => 'sent',
            in_array($this->status, [self::NOT_CONFIRMED, self::CANCELLED], true) => 'stopped',
            ! $this->isFromUgvos() => 'ready',
            default => match ($this->admissionMapping?->attribution_status) {
                null => 'unmatched',
                PrAdmissionMapping::ELIGIBLE => 'ready',
                PrAdmissionMapping::ATTENTION => 'reversed',
                default => 'incomplete',
            },
        };
    }

    /** Open leads a person can verify now: matched and eligible, where the admission is in UGVOS. */
    public function scopeReadyToVerify(Builder $query, bool $ready = true): Builder
    {
        $eligible = fn (Builder $query) => $query->whereNotIn('programme', config('ugvos.programmes'))
            ->orWhereHas('admissionMapping', fn (Builder $mapping) => $mapping->where('attribution_status', PrAdmissionMapping::ELIGIBLE));

        return $query->whereIn('status', self::OPEN)->when($ready, fn (Builder $query) => $query->where($eligible), fn (Builder $query) => $query->whereNot($eligible));
    }

    /** The programme row; the programme column holds its slug. */
    public function programmeRecord(): BelongsTo
    {
        return $this->belongsTo(AffiliateProgramme::class, 'programme', 'slug');
    }

    /**
     * A mobile number reduced for matching: digits only, Bangla digits read
     * as Latin, the last eleven kept, so 01711-000000, +8801711000000 and
     * ০১৭১১০০০০০০ are the same number.
     */
    public static function phoneKey(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', strtr((string) $phone, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']));

        return $digits === '' ? null : substr($digits, -11);
    }

    /** Whether the lead was registered long enough before an application sent at this moment. */
    public function isInTimeFor(Carbon $moment): bool
    {
        // UGVOS knows only the date of some older applications: midnight then means "that day",
        // and only a lead from an earlier day was surely in time.
        return $moment->isStartOfDay()
            ? $this->earliestAdmissionOn()->lte($moment)
            : $this->created_at->copy()->addHours(self::HOURS_BEFORE_APPLICATION)->lte($moment);
    }

    /** The earliest admission date this lead can count for: a day after it was registered. */
    public function earliestAdmissionOn(): Carbon
    {
        return $this->created_at->copy()->startOfDay()->addDays(self::DAYS_BEFORE_ADMISSION);
    }

    /** The day RICH should have verified a confirmed admission by. */
    public function verifyBy(): ?Carbon
    {
        return $this->admitted_at?->copy()->addDays(self::VERIFY_DAYS);
    }

    public function isVerifyOverdue(): bool
    {
        return $this->status === self::ADMITTED && $this->verifyBy()?->isPast();
    }

    /** A rewarded admission can be cancelled, taking the reward back, for 30 days after the admission date. */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::CONFIRMED, self::PAID], true)
            && $this->confirmed_on !== null && now()->startOfDay()->lte($this->confirmed_on->copy()->addDays(self::CANCEL_DAYS));
    }

    /**
     * How far along the tracker a lead is: 0 submitted, 1 admission (or deal)
     * confirmed, 2 verified with the reward added; null once it has stopped.
     */
    public function stageIndex(): ?int
    {
        return match ($this->status) {
            self::PENDING, self::REVIEW => 0,
            self::ADMITTED, self::CONFIRMED => 1,
            self::PAID => 2,
            default => null,
        };
    }

    public function admitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** What confirming this lead pays: its points at the programme's point value, or the programme's fixed reward. */
    public function rewardDueMinor(): ?int
    {
        $programme = $this->programmeRecord;

        return match (true) {
            $programme === null => null,
            $this->points !== null && $programme->point_value_minor !== null => $programme->rewardForPoints($this->points),
            default => $programme->reward_minor,
        };
    }

    /** The level the lead was sent for, in the page's language. */
    public function levelLabel(): ?string
    {
        return $this->level ? ($this->programmeRecord?->tiers()[$this->level]['label'] ?? $this->level) : null;
    }

    /** The programme's short name, or the stored slug if the programme is gone. */
    public function programmeName(): string
    {
        return $this->programmeRecord?->shortName() ?? $this->programme;
    }

    /**
     * The programme's own questions as this lead answered them, for display:
     * the label in the page's language, the type and a readable value. Files
     * carry a URL that checks who is asking.
     *
     * @return array<int, array{id: string, label: string, type: string, text: string, url: ?string}>
     */
    public function answerList(): array
    {
        $bn = app()->getLocale() === 'bn';

        return collect($this->answers ?? [])->map(function (array $answer, string $id) use ($bn) {
            $upload = in_array($answer['type'], [AffiliateProgrammeField::FILE, AffiliateProgrammeField::IMAGE], true);

            return [
                'id' => $id,
                'label' => ($bn && filled($answer['label_bn'] ?? null)) ? $answer['label_bn'] : $answer['label'],
                'type' => $answer['type'],
                'text' => match (true) {
                    $upload => $answer['value']['name'] ?? '',
                    $answer['type'] === AffiliateProgrammeField::DATE => rescue(fn () => Carbon::parse($answer['value'])->translatedFormat('j M Y'), (string) $answer['value'], false),
                    default => (string) $answer['value'],
                },
                'url' => $upload ? route('affiliate.leads.file', [$this, $id]) : null,
            ];
        })->values()->all();
    }

    /** The stored file behind an upload answer, if there is one. */
    public function answerFile(string $id): ?array
    {
        $answer = $this->answers[$id] ?? null;

        return $answer && in_array($answer['type'], [AffiliateProgrammeField::FILE, AffiliateProgrammeField::IMAGE], true)
            ? $answer['value']
            : null;
    }

    /** Whether someone may see this lead's answers and files: its partner, the programme's owner or an administrator. */
    public function isVisibleTo(?User $user): bool
    {
        return $user !== null && (
            $user->isAdmin()
            || $this->affiliate?->user_id === $user->id
            || ($this->programmeRecord?->owner_id !== null && $this->programmeRecord->owner_id === $user->id)
        );
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/u', trim($this->name)) ?: [];

        return mb_strtoupper(collect($words)->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    }
}
