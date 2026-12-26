<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * An Earn with us programme: what a partner refers, how it works and what
 * it pays.
 *
 * The slug is stored on enrolments and leads, so it never changes once the
 * programme has partners. Text fields are English with a `_bn` twin; read
 * `$programme->title` and the page's language comes back.
 */
class AffiliateProgramme extends Model
{
    use HasTranslations;

    /** Being written by its owner; nobody else sees it. */
    public const DRAFT = 'draft';

    /** Sent for review; staff put it live. */
    public const PENDING = 'pending';

    /** On the Earn with us page and open to partners. */
    public const LIVE = 'live';

    /** No new partners or leads; existing ones keep their history. */
    public const CLOSED = 'closed';

    public const STATUSES = [self::DRAFT, self::PENDING, self::LIVE, self::CLOSED];

    /** The categories the page has a label for, in lang affiliate.categories. */
    /** The group whose programmes take student leads that the Admission Office confirms. */
    public const ADMISSION_GROUP = 'admission-ambassador';

    /** The programme that refers clients to RICH's services. */
    public const CONSULTANCY = 'partnership';

    public const CATEGORIES = ['consultancy', 'education', 'training', 'research', 'innovation', 'careers'];

    protected array $translatable = [
        'title',
        'short_title',
        'summary',
        'description',
        'instructions',
        'incentive',
        'eligibility',
        'conduct',
        'confirm_label',
    ];

    protected $fillable = [
        'slug', 'owner_id', 'parent_id', 'category', 'status', 'position',
        'title', 'title_bn', 'short_title', 'short_title_bn', 'summary', 'summary_bn',
        'description', 'description_bn', 'instructions', 'instructions_bn', 'incentive', 'incentive_bn',
        'eligibility', 'eligibility_bn', 'conduct', 'conduct_bn', 'confirm_label', 'confirm_label_bn',
        'thumbnail', 'video_url', 'reward_minor', 'point_value_minor', 'reward_tiers', 'starts_on', 'ends_on', 'asks_course', 'is_sample', 'published_at', 'submitted_at', 'review_note',
    ];

    protected $casts = [
        'instructions' => 'array',
        'instructions_bn' => 'array',
        'incentive' => 'array',
        'incentive_bn' => 'array',
        'reward_minor' => 'integer',
        'point_value_minor' => 'integer',
        'reward_tiers' => 'array',
        'starts_on' => 'date',
        'ends_on' => 'date',
        'asks_course' => 'boolean',
        'is_sample' => 'boolean',
        'published_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $programme) {
            $programme->slug ??= static::newSlug($programme->title);
        });

        static::saving(function (self $programme) {
            if ($programme->status === self::LIVE) {
                $programme->published_at ??= now();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** The consultant who runs it; null for the ones the Cell runs. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** The group this programme belongs to, such as Admission Ambassador. */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** The programmes inside this group, in page order. */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    /** The programmes inside this group that partners can see. */
    public function liveChildren(): HasMany
    {
        return $this->children()->where('status', self::LIVE);
    }

    /** The programme's own lead questions, in form order. */
    public function fields(): HasMany
    {
        return $this->hasMany(AffiliateProgrammeField::class, 'programme_id')->orderBy('position')->orderBy('id');
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(AffiliateEnrolment::class, 'programme', 'slug');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(AffiliateLead::class, 'programme', 'slug');
    }

    /** Live programmes in page order. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', self::LIVE)->ordered();
    }

    /** The slugs of the admission programmes (one per university), whose leads the Admission Office confirms. */
    public static function admissionSlugs(): array
    {
        return static::query()->whereHas('parent', fn (Builder $q) => $q->where('slug', self::ADMISSION_GROUP))->pluck('slug')->all();
    }

    /**
     * The Admission Ambassador group this programme belongs to: the group
     * itself, or the group above a university's programme. Load parent first.
     */
    public function admissionFamily(): ?self
    {
        return match (true) {
            $this->slug === self::ADMISSION_GROUP => $this,
            $this->parent?->slug === self::ADMISSION_GROUP => $this->parent,
            default => null,
        };
    }

    /** Programmes that stand on their own: groups and ungrouped ones, never a group's members. */
    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * What a partner joins and sends leads to: every live programme that is
     * not a group. A group is only a page that gathers its programmes.
     */
    public function scopeJoinable(Builder $query): Builder
    {
        return $query->live()->whereDoesntHave('children');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    public function isLive(): bool
    {
        return $this->status === self::LIVE;
    }

    /** Whether this programme gathers others rather than taking partners itself. */
    public function isGroup(): bool
    {
        return $this->relationLoaded('children') ? $this->children->isNotEmpty() : $this->children()->exists();
    }

    /** The short name for tight places, or the full title. */
    public function shortName(): string
    {
        return $this->short_title ?: $this->title;
    }

    /** The university an Admission Ambassador programme runs at, from its English title: "UGV", "Kingston". */
    public function university(): string
    {
        return Str::before((string) $this->inLocale('title', 'en'), ' ');
    }

    /** Whether its owner may still change it: anything but a closed programme. */
    public function isEditable(): bool
    {
        return $this->status !== self::CLOSED;
    }

    /**
     * Saves the lead form from the consultant's question rows, in row order.
     * A row with an id updates that question (or removes it when "remove" is
     * ticked); a new row with no label is an unused blank and is skipped.
     *
     * @param  array<int, array{id?: int|string|null, type?: string, label?: ?string, label_bn?: ?string, help?: ?string, help_bn?: ?string, required?: mixed, remove?: mixed}>  $rows
     */
    public function syncFields(array $rows): void
    {
        $existing = $this->fields()->get()->keyBy('id');
        $position = 0;

        foreach ($rows as $row) {
            $field = filled($row['id'] ?? null) ? $existing->get((int) $row['id']) : null;
            if (! empty($row['remove'])) {
                $field?->delete();

                continue;
            }
            if (! $field && blank($row['label'] ?? null)) {
                continue;
            }

            $values = [
                'type' => $row['type'],
                'label' => $row['label'],
                'label_bn' => $row['label_bn'] ?? null,
                'help' => $row['help'] ?? null,
                'help_bn' => $row['help_bn'] ?? null,
                'is_required' => ! empty($row['required']),
                'position' => ++$position,
            ];
            $field ? $field->update($values) : $this->fields()->create($values);
        }
    }

    /** The date that confirms a lead here: "Admission date", "Deal closing date". */
    public function confirmLabel(): string
    {
        return $this->confirm_label ?: __('affiliate.leads.confirmed_on');
    }

    /** Validation rules for this programme's own questions, keyed answers.{id}. */
    public function answerRules(): array
    {
        return $this->fields->mapWithKeys(fn (AffiliateProgrammeField $f) => [$f->ruleKey() => $f->rules()])
            ->put('answers', ['nullable', 'array'])
            ->all();
    }

    /** The field labels, so errors read "The Admission letter field is required". */
    public function answerAttributes(): array
    {
        return $this->fields->mapWithKeys(fn (AffiliateProgrammeField $f) => [$f->ruleKey() => $f->label])->all();
    }

    /**
     * What a new lead keeps from the validated answers, uploads stored.
     *
     * @param  array<int|string, mixed>  $input  answers keyed by field id
     * @return array<string, array> keyed by field id; empty answers are left out
     */
    public function answersFrom(array $input, int $affiliateId): array
    {
        return $this->fields
            ->mapWithKeys(fn (AffiliateProgrammeField $f) => [(string) $f->id => $f->answerFor($input[$f->id] ?? null, $affiliateId)])
            ->filter()
            ->all();
    }

    /** The reward line: points by level, "BDT 2,000", or before one is set "set in the Incentive Schedule". */
    public function rewardText(): string
    {
        if ($this->hasTiers()) {
            return collect($this->tiers())
                ->map(fn (array $tier) => __('affiliate.reward.tier', [
                    'level' => $tier['label'],
                    'points' => Affiliate::digits(number_format($tier['points'])),
                    'amount' => Affiliate::money($this->rewardForPoints($tier['points'])),
                ]))
                ->implode(__('affiliate.reward.tier_join'));
        }

        return $this->reward_minor ? Affiliate::money($this->reward_minor) : __('affiliate.reward.schedule');
    }

    /** Whether the reward is in points, by level of study (or any other tier). */
    public function hasTiers(): bool
    {
        return filled($this->reward_tiers) && $this->point_value_minor;
    }

    /**
     * The tiers in the page's language, keyed by their stored key.
     *
     * @return array<string, array{label: string, points: int}>
     */
    public function tiers(): array
    {
        $bn = app()->getLocale() === 'bn';

        return collect($this->reward_tiers ?? [])
            ->filter(fn ($tier) => is_array($tier) && filled($tier['key'] ?? null))
            ->mapWithKeys(fn (array $tier) => [$tier['key'] => [
                'label' => ($bn ? ($tier['label_bn'] ?? null) : null) ?: ($tier['label'] ?? $tier['key']),
                'points' => (int) ($tier['points'] ?? 0),
            ]])
            ->all();
    }

    /**
     * The conditions without the lines that state the reward (points or
     * taka), for pages seen before joining: the reward is shown to members only.
     *
     * @return list<string>
     */
    public function conditionsWithoutReward(): array
    {
        return array_values(array_filter(
            (array) ($this->incentive ?? []),
            fn ($line) => ! preg_match('/[0-9০-৯][0-9০-৯,]*\s*(points?|পয়েন্ট)|৳|টাকা/iu', (string) $line),
        ));
    }

    public function pointsFor(?string $tier): ?int
    {
        return $this->tiers()[$tier]['points'] ?? null;
    }

    /** What a number of points is worth, in poisha. */
    public function rewardForPoints(int $points): int
    {
        return $points * (int) $this->point_value_minor;
    }

    /** Whether leads may be sent on a day: inside the programme's period, where it has one. */
    public function acceptsLeadsOn(\DateTimeInterface $day): bool
    {
        $day = Carbon::instance($day)->startOfDay();

        return ! ($this->starts_on && $day->lt($this->starts_on)) && ! ($this->ends_on && $day->gt($this->ends_on));
    }

    /** Why leads cannot be sent today, or null when they can. */
    public function leadWindowMessage(): ?string
    {
        return match (true) {
            $this->starts_on && now()->startOfDay()->lt($this->starts_on) => __('affiliate.leads.opens_on', ['date' => Affiliate::date($this->starts_on)]),
            $this->ends_on && now()->startOfDay()->gt($this->ends_on) => __('affiliate.leads.closed_on', ['date' => Affiliate::date($this->ends_on)]),
            default => null,
        };
    }

    /** Launch images ship in public/media; uploaded ones live on the public disk. */
    public function thumbnailUrl(): ?string
    {
        return match (true) {
            blank($this->thumbnail) => null,
            Str::startsWith($this->thumbnail, ['http://', 'https://']) => $this->thumbnail,
            Str::startsWith($this->thumbnail, 'media/') => asset($this->thumbnail),
            default => Storage::disk('public')->url($this->thumbnail),
        };
    }

    /** A YouTube or Vimeo link as a privacy-friendly embed URL; null for any other link. */
    public function videoEmbedUrl(): ?string
    {
        $url = (string) $this->video_url;

        return match (true) {
            (bool) preg_match('~(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([\w-]{11})~', $url, $m) => 'https://www.youtube-nocookie.com/embed/'.$m[1],
            (bool) preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m) => 'https://player.vimeo.com/video/'.$m[1],
            default => null,
        };
    }

    /** The description as paragraphs, split on blank lines. */
    public function descriptionParagraphs(): array
    {
        return array_values(array_filter(array_map('trim', preg_split("/\R{2,}/", (string) $this->description))));
    }

    /** A URL-safe slug that fits the 30-character programme columns. */
    public static function newSlug(string $title): string
    {
        // Whole words up to 26 characters, leaving room for a "-2" suffix.
        $base = '';
        foreach (explode('-', Str::slug($title)) as $word) {
            if ($word === '' || strlen(ltrim($base.'-'.$word, '-')) > 26) {
                break;
            }
            $base = ltrim($base.'-'.$word, '-');
        }
        $base = $base ?: substr(Str::slug($title), 0, 26) ?: 'programme';
        $slug = $base;
        for ($n = 2; static::where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
