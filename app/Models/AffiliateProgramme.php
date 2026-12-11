<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        'slug', 'owner_id', 'category', 'status', 'position',
        'title', 'title_bn', 'short_title', 'short_title_bn', 'summary', 'summary_bn',
        'description', 'description_bn', 'instructions', 'instructions_bn', 'incentive', 'incentive_bn',
        'eligibility', 'eligibility_bn', 'conduct', 'conduct_bn', 'confirm_label', 'confirm_label_bn',
        'thumbnail', 'video_url', 'reward_minor', 'asks_course', 'is_sample', 'published_at', 'submitted_at', 'review_note',
    ];

    protected $casts = [
        'instructions' => 'array',
        'instructions_bn' => 'array',
        'incentive' => 'array',
        'incentive_bn' => 'array',
        'reward_minor' => 'integer',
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

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    public function isLive(): bool
    {
        return $this->status === self::LIVE;
    }

    /** The short name for tight places, or the full title. */
    public function shortName(): string
    {
        return $this->short_title ?: $this->title;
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

    /** The reward line: "BDT 2,000" or, before one is set, "set in the Incentive Schedule". */
    public function rewardText(): string
    {
        return $this->reward_minor ? Affiliate::money($this->reward_minor) : __('affiliate.reward.schedule');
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
