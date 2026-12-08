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
        $emailKey = fn (?string $email): string => Str::lower(trim((string) $email));
        $applicationsByUser = $applications->whereNotNull('user_id')->keyBy('user_id');
        $applicationsByEmail = $applications->filter(fn (ConsultancyApplication $application) => filled($application->email))
            ->groupBy(fn (ConsultancyApplication $application) => $emailKey($application->email));
        $innovatorsByEmail = $innovators->countBy(fn (User $user) => $emailKey($user->email));

        return $innovators->mapWithKeys(function (User $user) use ($emailKey, $applicationsByUser, $applicationsByEmail, $innovatorsByEmail) {
            $email = $emailKey($user->email);
            $candidates = $applicationsByEmail->get($email);
            $match = $innovatorsByEmail->get($email) === 1 && $candidates?->count() === 1
                ? $candidates->first()
                : $applicationsByUser->get($user->id);

            return [$user->id => $match];
        })->filter();
    }
}
