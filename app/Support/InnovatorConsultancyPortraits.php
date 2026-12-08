<?php

namespace App\Support;

use App\Models\ConsultancyApplication;
use App\Models\Expert;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class InnovatorConsultancyPortraits
{
    public static function matches(Collection $innovators, Collection $consultants): Collection
    {
        $applications = $consultants->map(fn (Expert $expert) => $expert->consultancyApplication)->filter();
        $experts = $consultants->keyBy('id');

        return self::matchApplications($innovators, $applications)
            ->map(fn (ConsultancyApplication $application) => $experts->get($application->expert_id));
    }

    public static function matchApplications(Collection $innovators, Collection $applications): Collection
    {
        $nameKey = fn (string $name): string => Str::lower(Str::squish($name));
        $applicationsByUser = $applications->whereNotNull('user_id')->keyBy('user_id');
        $applicationsByName = $applications->groupBy(fn (ConsultancyApplication $application) => $nameKey($application->name));
        $innovatorsByName = $innovators->countBy(fn (User $user) => $nameKey($user->name));
        $innovatorIds = $innovators->keyBy('id');

        return $innovators->mapWithKeys(function (User $user) use ($nameKey, $applicationsByUser, $applicationsByName, $innovatorsByName, $innovatorIds) {
            $match = $applicationsByUser->get($user->id);
            $name = $nameKey($user->name);
            $candidates = $applicationsByName->get($name);
            if ($match === null && $innovatorsByName->get($name) === 1 && $candidates?->count() === 1) {
                $candidate = $candidates->first();
                if (! $innovatorIds->has($candidate->user_id)) {
                    $match = $candidate;
                }
            }

            return [$user->id => $match];
        })->filter();
    }
}
