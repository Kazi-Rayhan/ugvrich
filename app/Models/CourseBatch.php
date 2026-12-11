<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseBatch extends Model
{
    protected $fillable = ['name', 'slug', 'teacher_name', 'other_information'];
}
