<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class InnovatorRegistrationPolicy extends Model
{
    protected $fillable = ['title', 'description', 'title_bn', 'description_bn'];

    public static function current(): Collection
    {
        return static::query()->orderBy('id')->get(['id', 'title', 'description', 'title_bn', 'description_bn']);
    }

    public static function version(Collection $policies): string
    {
        return hash('sha256', $policies->toJson());
    }
}
