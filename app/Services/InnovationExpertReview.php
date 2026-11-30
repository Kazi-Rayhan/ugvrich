<?php

namespace App\Services;

use App\Models\InnovationExpertApplication;
use App\Models\User;
use App\Notifications\InnovationExpertApproved;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

class InnovationExpertReview
{
    public function approve(InnovationExpertApplication $record): bool
    {
        DB::transaction(function () use ($record) {
            $application = InnovationExpertApplication::lockForUpdate()->findOrFail($record->id);
            $user = User::find($application->user_id)
                ?? User::whereRaw('LOWER(email) = ?', [Str::lower($application->email)])->first()
                ?? User::firstOrCreate(['email' => Str::lower($application->email)], [
                    'name' => $application->name,
                    'password' => Str::random(64),
                    'role' => User::INNOVATION_EXPERT,
                ]);

            $application->update(['status' => 'approved', 'user_id' => $user->id]);
        });

        try {
            return DB::transaction(function () use ($record) {
                $application = InnovationExpertApplication::lockForUpdate()->findOrFail($record->id);
                if ($application->approval_email_sent_at) {
                    return true;
                }

                $user = User::findOrFail($application->user_id);
                $setupUrl = $user->role === User::INNOVATION_EXPERT
                    ? route('password.reset', ['token' => Password::broker()->createToken($user), 'email' => $user->email])
                    : null;
                $user->notifyNow(new InnovationExpertApproved($application->reference, $setupUrl));
                $application->update(['approval_email_sent_at' => now()]);

                return true;
            });
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
