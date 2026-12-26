<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One synchronization run with UGVOS: the open PR leads, one registration date
 * after another. A run may take several jobs; its items (one per lead) say where
 * to go on. Its figures are counted from the items
 * by the job itself, so they show work that is really done.
 */
class UgvosSyncLog extends Model
{
    public const SCHEDULED = 'scheduled';

    public const MANUAL = 'manual';

    public const PENDING = 'pending';

    public const FETCHING = 'fetching';

    public const PROCESSING = 'processing';

    public const MATCHING = 'matching';

    public const COMPLETED = 'completed';

    public const FAILED = 'failed';

    /** The last stage, under the status "matching": admissions linked earlier are read again. */
    public const LINKED = 'linked';

    public const STATUSES = [
        self::PENDING => 'Pending',
        self::FETCHING => 'Fetching',
        self::PROCESSING => 'Processing',
        self::MATCHING => 'Matching',
        self::COMPLETED => 'Completed',
        self::FAILED => 'Failed',
    ];

    public const ACTIVE = [self::PENDING, self::FETCHING, self::PROCESSING, self::MATCHING];

    /** An unfinished run that has not moved for this long is waiting for a queue worker or a retry. */
    private const STALLED_MINUTES = 2;

    protected $guarded = ['id'];

    protected $casts = ['started_at' => 'datetime', 'completed_at' => 'datetime', 'current_lead_date' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(UgvosSyncItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE);
    }

    public static function lastSuccess(): ?self
    {
        return static::where('status', self::COMPLETED)->latest('id')->first();
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }

    public function isStalled(): bool
    {
        return $this->isActive() && $this->updated_at->lt(now()->subMinutes(self::STALLED_MINUTES));
    }

    /** The last run may be taken up again after a failure; any finished run may try its failed records again. */
    public function canBeRetried(): bool
    {
        return match ($this->status) {
            self::FAILED => ! static::where('id', '>', $this->id)->exists(),
            self::COMPLETED => $this->records_failed > 0 && $this->retryableItems()->exists(),
            default => false,
        };
    }

    /** Leads whose lookup failed; they can be looked up again. */
    public function retryableItems(): HasMany
    {
        return $this->items()->where('status', UgvosSyncItem::FAILED);
    }

    public function reference(): string
    {
        return 'SYNC-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /** A lead looks right, but a person has to decide. */
    public function needReview(): int
    {
        return $this->records_pending + $this->records_conflicted;
    }

    /** The share of the run's leads that is done. */
    public function percent(): int
    {
        return match (true) {
            $this->status === self::COMPLETED => 100,
            ! $this->total_records => 0,
            default => min(99, intdiv(100 * $this->records_processed, $this->total_records)),
        };
    }

    /** @return list<array{label: string, state: string, detail: string}> state: done, current, waiting or failed */
    public function stages(): array
    {
        $order = [self::FETCHING, self::PROCESSING, self::MATCHING, self::LINKED];
        $at = match (true) {
            $this->status === self::COMPLETED => 4,
            $this->status === self::PENDING, $this->stage === null => -1,
            default => (int) array_search($this->stage, $order, true),
        };
        $labels = ['Fetching candidates', 'Processing candidates', 'Matching PR leads', 'Rechecking linked admissions'];

        return array_map(function (string $label, int $step) use ($at): array {
            $state = match (true) {
                $step < $at => 'done',
                $step > $at => 'waiting',
                default => $this->status === self::FAILED ? 'failed' : 'current',
            };

            return ['label' => $label, 'state' => $state,
                'detail' => ['done' => 'Completed', 'current' => 'In progress', 'waiting' => 'Pending', 'failed' => 'Failed'][$state]];
        }, $labels, array_keys($labels));
    }

    public function duration(): ?string
    {
        if (! $this->started_at) {
            return null;
        }
        $seconds = (int) $this->started_at->diffInSeconds($this->completed_at ?? now(), true);

        return $seconds < 60 ? $seconds.' s' : intdiv($seconds, 60).' min '.($seconds % 60).' s';
    }
}
