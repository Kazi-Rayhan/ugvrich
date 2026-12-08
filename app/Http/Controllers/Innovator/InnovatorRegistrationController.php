<?php

namespace App\Http\Controllers\Innovator;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\InnovatorWelcome;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class InnovatorRegistrationController extends Controller
{
    public function create(Request $request)
    {
        if ($request->user()?->innovatorMembership) {
            return redirect()->route('innovator.dashboard');
        }

        return view('innovator.register', ['savedProfile' => $request->user()?->registrationProfile() ?? []]);
    }

    public function store(Request $request)
    {
        $account = $request->user();
        if ($account?->innovatorMembership) {
            return redirect()->route('innovator.dashboard');
        }

        $savedPhone = $account?->registrationProfile()['phone'];
        if (filled($savedPhone)) {
            $request->mergeIfMissing(['phone' => $savedPhone]);
        }

        $accountRules = $account ? [] : [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:180'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
        $data = $request->validate($accountRules + [
            'phone' => ['required', 'string', 'max:40'],
            'member_type' => ['required', Rule::in(['student', 'lecturer'])],
            'affiliation' => ['required', Rule::in(['ugv', 'external'])],
            'team_role' => ['nullable', Rule::in(['leader', 'member', 'supervisor'])],
            'can_supervise' => ['exclude_unless:member_type,lecturer', 'sometimes', 'boolean'],
            'student_id' => ['exclude_unless:member_type,student', 'required', 'string', 'max:60'],
            'designation' => ['exclude_unless:member_type,lecturer', 'required', 'string', 'max:150'],
        ]);
        $email = Str::lower($account?->email ?? $data['email']);
        if (! $account && User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => __('innovator.membership.email_exists')]);
        }

        try {
            $user = DB::transaction(function () use ($account, $data, $email) {
                $user = $account ? User::lockForUpdate()->findOrFail($account->id) : User::create([
                    'name' => $data['name'], 'email' => $email, 'password' => $data['password'], 'role' => User::INNOVATOR,
                ]);
                if ($user->innovatorMembership) {
                    return $user;
                }

                $profile = $user->profile();
                if (blank($profile->phone)) {
                    $profile->update(['phone' => $data['phone']]);
                }

                $role = $data['team_role'] ?? 'member';
                $user->innovatorMembership()->create([
                    'member_code' => 'INV-'.Str::upper((string) Str::ulid()),
                    'member_type' => $data['member_type'],
                    'affiliation' => $data['affiliation'],
                    'team_role' => $role,
                    'can_supervise' => $role === 'supervisor' || ($data['can_supervise'] ?? false),
                    'student_id' => $data['student_id'] ?? null,
                    'designation' => $data['designation'] ?? null,
                ]);
                $user->unsetRelation('innovatorMembership');

                DB::afterCommit(function () use ($user): void {
                    try {
                        $user->notify(new InnovatorWelcome);
                    } catch (TransportExceptionInterface $exception) {
                        report($exception);
                    }
                });

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if ($account || ! User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                throw $exception;
            }
            throw ValidationException::withMessages(['email' => __('innovator.membership.email_exists')]);
        }

        if (! $account) {
            Auth::login($user);
            $request->session()->regenerate();
        } else {
            $account->unsetRelation('innovatorMembership');
            $account->unsetRelation('researcherProfile');
        }

        return redirect()->route('innovator.dashboard');
    }

    public function supervise(Request $request)
    {
        $data = $request->validate(['team_role' => ['required', Rule::in(['leader', 'supervisor'])]]);
        $membership = $request->user()->innovatorMembership;
        if (! $membership) {
            return redirect()->route('innovator.register', ['team_role' => $data['team_role']]);
        }

        if ($data['team_role'] === 'supervisor') {
            $membership->update(['can_supervise' => true]);
        } elseif ($membership->team_role === 'supervisor') {
            $membership->update(['team_role' => 'leader', 'can_supervise' => true]);
        }

        return redirect()->route('innovator.dashboard')->with('saved', __('portals.role_saved'));
    }
}
