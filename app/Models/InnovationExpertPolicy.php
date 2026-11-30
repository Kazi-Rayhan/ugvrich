<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InnovationExpertPolicy extends Model
{
    protected $fillable = ['title', 'title_bn', 'sections'];

    protected $casts = ['sections' => 'array'];
}
