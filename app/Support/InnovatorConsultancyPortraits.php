<?php

namespace App\Support;

use App\Models\Expert;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class InnovatorConsultancyPortraits
{
    public static function matches(Collection $innovators, Collection $consultants): Collection
    {
        $nameKey = fn (string $name): string => Str::lower(Str::squish($name));
        $consultantsByUser = $consultants->filter(fn (Expert $expert) => $expert->consultancyApplication?->user_id !== null)
            ->keyBy('consultancyApplication.user_id');
        $consultantsByName = $consultants->groupBy(fn (Expert $expert) => $nameKey($expert->consultancyApplication?->name ?? $expert->name));
        $innovatorsByName = $innovators->countBy(fn (User $user) => $nameKey($user->name));
        $innovatorIds = $innovators->keyBy('id');

        return $innovators->mapWithKeys(function (User $user) use ($nameKey, $consultantsByUser, $consultantsByName, $innovatorsByName, $innovatorIds) {
            $match = $consultantsByUser->get($user->id);
            $name = $nameKey($user->name);
            $candidates = $consultantsByName->get($name);
            if ($match === null && $innovatorsByName->get($name) === 1 && $candidates?->count() === 1) {
                $candidate = $candidates->first();
                if (! $innovatorIds->has($candidate->consultancyApplication?->user_id)) {
                    $match = $candidate;
                }
            }

            return [$user->id => $match];
        })->filter();
    }
}
