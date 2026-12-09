<?php

namespace App\Models;

use App\Support\Money;
use App\Support\Vocabulary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class IdeaSubmission extends Model
{
    public const REVIEW_STAGES = ['idea', 'evaluation'];

    public const APPROVED_STATUSES = ['primary_selected', 'final_selected', 'accepted'];

    protected $guarded = [];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'details' => 'array',
        'prototype_photos' => 'array',
        'selection_notice_sent_at' => 'datetime',
        'stage_changed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $idea) {
            if ($idea->isDirty('stage')) {
                $idea->stage_changed_at = now();
            }
        });
    }

    /** The innovator account it was submitted from. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isLedBy(User $user): bool
    {
        return (int) ($this->team_leader_id ?? $this->user_id) === (int) $user->id;
    }

    public function scopeLedBy(Builder $query, User $user): Builder
    {
        return $query->where(fn (Builder $ideas) => $ideas
            ->where('team_leader_id', $user->id)
            ->orWhere(fn (Builder $original) => $original->whereNull('team_leader_id')->where('user_id', $user->id)));
    }

    public function messages(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(IdeaSubmissionMessage::class);
    }

    public function team(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'idea_team_memberships')
            ->withPivot('team_role')->withTimestamps();
    }

    public function canBeApproved(): bool
    {
        return in_array($this->status, ['new', 'in_review', 'on_hold', 'declined'], true);
    }

    public function isApproved(): bool
    {
        return in_array($this->status, self::APPROVED_STATUSES, true);
    }

    public function hasTimelineAccess(): bool
    {
        return $this->isApproved() && filled($this->details['agreement_signed_at'] ?? null);
    }

    public function isPublicPrototype(): bool
    {
        return $this->isApproved() && (
            ! empty($this->prototype_photos)
            || ($this->hasTimelineAccess()
                && ($this->stage === 'prototype' || preg_match('/\b(?:prototypes?|prototyping)\b|প্রোটোটাইপ/iu', $this->currentPhase()['title'] ?? '')))
        );
    }

    public function timelinePhases(): array
    {
        return $this->details['timeline_phases'] ?? [];
    }

    public function timelineVersion(): string
    {
        return hash('sha256', serialize([$this->timelinePhases(), $this->details['timeline_review'] ?? null]));
    }

    public function timelineReviewStatus(): ?string
    {
        return $this->details['timeline_review']['status'] ?? null;
    }

    public function canEditTimelineAsTeam(): bool
    {
        return $this->isApproved() && $this->timelineReviewStatus() === null;
    }

    public function canVerifyTimeline(): bool
    {
        return $this->isApproved() && $this->timelinePhases() !== []
            && in_array($this->timelineReviewStatus(), [null, 'team_confirmed'], true);
    }

    public function completedPhaseCount(): int
    {
        return (int) ($this->details['timeline_completed_count'] ?? 0);
    }

    public function currentPhase(): ?array
    {
        return $this->timelinePhases()[$this->completedPhaseCount()] ?? null;
    }

    public function currentPhaseVersion(): string
    {
        return hash('sha256', serialize($this->currentPhase()));
    }

    public function requestedAmountInPaisa(): ?int
    {
        if (isset($this->details['requested_amount_paisa'])) {
            return (int) $this->details['requested_amount_paisa'];
        }

        $items = $this->details['items'] ?? [];

        return $items ? collect($items)->sum(fn ($item) => (int) $item['quantity'] * Money::toMinor($item['price'])) : null;
    }

    public function ownerSharePercentage(): ?string
    {
        return $this->details['owner_share_percentage'] ?? null;
    }

    public function scopeVisibleToInnovator(Builder $query, User $user): Builder
    {
        return $query->where(fn (Builder $query) => $query->where('user_id', $user->id)
            ->orWhereHas('team', fn (Builder $team) => $team->whereKey($user->id)));
    }

    public function getCategoryNameAttribute(): ?string
    {
        return Vocabulary::label('idea_categories', $this->category);
    }

    /** IDEA-00012: the reference the submitter was given. */
    public function getReferenceAttribute(): string
    {
        return 'IDEA-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getDepartmentNameAttribute(): ?string
    {
        return Vocabulary::label('departments', $this->department);
    }

    public function getStageLabelAttribute(): ?string
    {
        return Vocabulary::label('idea_stages', $this->boardStage(), $this->stage);
    }

    public function boardStage(): string
    {
        if ($this->isApproved()) {
            return $this->hasTimelineAccess() || $this->timelineReviewStatus() === 'verified'
                ? 'deal_agreement'
                : 'delivery';
        }

        return $this->stage === 'idea' ? 'idea' : 'evaluation';
    }

    public function scopeInJourneyStage(Builder $query, string $stage): Builder
    {
        return match ($stage) {
            'delivery' => $query->whereIn('status', self::APPROVED_STATUSES)->whereNull('details->agreement_signed_at')
                ->where(fn (Builder $phases) => $phases->whereNull('details->timeline_review->status')
                    ->orWhere('details->timeline_review->status', '!=', 'verified')),
            'deal_agreement' => $query->whereIn('status', self::APPROVED_STATUSES)->where(
                fn (Builder $agreement) => $agreement->whereNotNull('details->agreement_signed_at')
                    ->orWhere('details->timeline_review->status', 'verified'),
            ),
            'evaluation' => $query->whereNotIn('status', self::APPROVED_STATUSES)->where('stage', '!=', 'idea'),
            default => $query->whereNotIn('status', self::APPROVED_STATUSES)->where('stage', $stage),
        };
    }
}
