<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InnovatorMembership extends Model
{
    protected $fillable = ['member_code', 'member_type', 'affiliation', 'team_role', 'can_supervise', 'student_id', 'designation', 'policy_review_required'];

    protected $casts = ['policy_review_required' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
