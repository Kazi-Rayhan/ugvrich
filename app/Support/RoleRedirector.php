<?php

namespace App\Support;

use App\Models\ConsultancyApplication;
use App\Models\User;

/** Default landing page for sign-in and impersonation. */
class RoleRedirector
{
    public static function pathFor(User $user): string
    {
        return match (true) {
            $user->role === User::CLIENT => route('client.dashboard', absolute: false),
            $user->role === User::EXPERT => route('expert.dashboard', absolute: false),
            $user->role === User::ADMIN => '/admin',
            $user->consultancyApplication()
                ->where('status', ConsultancyApplication::APPROVED)->exists() => route('expert.dashboard', absolute: false),
            $user->role === User::INNOVATOR => route('innovator.dashboard', absolute: false),
            $user->isResearcher() => route('researcher.dashboard', absolute: false),
            $user->isInnovator() => route('innovator.dashboard', absolute: false),
            $user->role === User::AFFILIATE => route('affiliate.dashboard', absolute: false),
            $user->role === User::INNOVATION_EXPERT => route('home', absolute: false),
            default => '/admin',
        };
    }
}
