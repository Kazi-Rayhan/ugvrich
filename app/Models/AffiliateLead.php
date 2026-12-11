<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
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

    protected $fillable = ['programme', 'name', 'phone', 'interest', 'expected_on', 'answers', 'status', 'reason', 'reward_minor', 'confirmed_on', 'confirmed_at', 'paid_at'];

    protected $casts = [
        'expected_on' => 'date',
        'answers' => 'array',
        'confirmed_on' => 'date',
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
