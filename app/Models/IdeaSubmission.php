<?php

namespace App\Models;

use App\Support\Vocabulary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class IdeaSubmission extends Model
{
    public const LEGACY_STAGES = [
        'business_model' => 'deal_agreement',
        'funding' => 'deal_agreement',
        'startup' => 'production',
        'market' => 'production',
    ];

    protected $guarded = [];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'details' => 'array',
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

    public function messages(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(IdeaSubmissionMessage::class);
    }

    public function innovationExperts(): BelongsToMany
    {
        return $this->belongsToMany(InnovationExpertApplication::class, 'idea_expert_assignments')->withTimestamps();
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
        return self::LEGACY_STAGES[$this->stage] ?? $this->stage;
    }
}
