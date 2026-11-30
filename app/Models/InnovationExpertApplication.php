<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InnovationExpertApplication extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'details', 'proof', 'status', 'user_id', 'approval_email_sent_at'];

    protected $casts = ['details' => 'array', 'proof' => 'array', 'approval_email_sent_at' => 'datetime'];

    public function assignedIdeas(): BelongsToMany
    {
        return $this->belongsToMany(IdeaSubmission::class, 'idea_expert_assignments')->withTimestamps();
    }

    public function engagement(): HasOne
    {
        return $this->hasOne(InnovationExpertEngagement::class);
    }

    public function getReferenceAttribute(): string
    {
        return 'IEX-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}
