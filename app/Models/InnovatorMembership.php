<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InnovatorMembership extends Model
{
    protected $fillable = ['member_code', 'member_type', 'affiliation', 'team_role', 'student_id', 'designation'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
