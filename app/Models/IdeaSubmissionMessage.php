<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdeaSubmissionMessage extends Model
{
    protected $fillable = ['body', 'from_team', 'kind', 'subject', 'channel'];

    protected $casts = ['from_team' => 'boolean'];
}
