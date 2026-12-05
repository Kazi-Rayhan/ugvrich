<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InnovatorPolicySignature extends Model
{
    public $timestamps = false;

    protected $fillable = ['version', 'policies', 'signature_path', 'signed_at'];

    protected $casts = ['policies' => 'array', 'signed_at' => 'datetime'];
}
