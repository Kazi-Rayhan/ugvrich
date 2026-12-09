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
    ];

    protected $fillable = [
        'slug', 'owner_id', 'category', 'status', 'position',
        'title', 'title_bn', 'short_title', 'short_title_bn', 'summary', 'summary_bn',
        'description', 'description_bn', 'instructions', 'instructions_bn', 'incentive', 'incentive_bn',
        'eligibility', 'eligibility_bn', 'conduct', 'conduct_bn',
        'thumbnail', 'video_url', 'reward_minor', 'asks_course', 'is_sample', 'published_at',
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

    /** A URL-safe slug that fits the 30-character programme columns. */
    public static function newSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 24, '') ?: 'programme';
        $base = rtrim($base, '-');
        $slug = $base;
        for ($n = 2; static::where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
