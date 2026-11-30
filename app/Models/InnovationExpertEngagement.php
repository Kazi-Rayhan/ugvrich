<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InnovationExpertEngagement extends Model
{
    protected $fillable = ['assigned_by', 'version', 'terms', 'signed_at', 'signed_by', 'signature_name', 'signature_path'];

    protected $casts = ['terms' => 'array', 'signed_at' => 'datetime'];
}
