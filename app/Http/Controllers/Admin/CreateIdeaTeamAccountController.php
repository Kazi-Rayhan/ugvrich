<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Services\InnovatorIdeaTeam;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class CreateIdeaTeamAccountController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(InnovatorIdeaTeam::RULES + [
            'leader_code' => ['nullable', 'string', 'max:800'],
            'account_role' => ['required', Rule::in(['leader', 'supervisor', 'member'])],
            'account_name' => ['required', 'string', 'max:150'],
            'account_email' => ['required', 'email:rfc', 'max:180'],
            'account_phone' => ['nullable', 'string', 'max:40'],
            'account_member_type' => ['required', Rule::in($request->input('account_role') === 'supervisor' ? ['lecturer'] : ['student', 'lecturer', 'partner'])],
            'account_affiliation' => ['required', Rule::in(['ugv', 'external'])],
            'account_student_id' => ['exclude_unless:account_member_type,student', 'required', 'string', 'max:60'],
            'account_designation' => ['exclude_unless:account_member_type,lecturer', 'required', 'string', 'max:150'],
            'account_organization' => ['exclude_unless:account_member_type,partner', 'required', 'string', 'max:150'],
        ], [], ['account_organization' => 'organization name']);

        $email = Str::lower($data['account_email']);
        $existing = User::query()->whereRaw('LOWER(email) = ?', [$email]);
        if ($existing->exists()) {
            throw ValidationException::withMessages(['account_email' => 'An account already uses this email. Use its membership ID if it is registered as an innovator.']);
        }

        try {
            $membership = DB::transaction(function () use ($data, $email) {
                $user = User::create([
                    'name' => $data['account_name'],
                    'email' => $email,
                    'password' => Str::random(64),
                    'role' => User::INNOVATOR,
                ]);
                $user->profile()->update([
                    'phone' => $data['account_phone'] ?? null,
                    'organization' => $data['account_organization'] ?? null,
                ]);

                return $user->innovatorMembership()->create([
                    'member_code' => 'INV-'.Str::upper((string) Str::ulid()),
                    'member_type' => $data['account_member_type'],
                    'affiliation' => $data['account_affiliation'],
                    'team_role' => $data['account_role'],
                    'can_supervise' => $data['account_role'] === 'supervisor',
                    'student_id' => $data['account_student_id'] ?? null,
                    'designation' => $data['account_designation'] ?? null,
                ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! $existing->exists()) {
                throw $exception;
            }

            throw ValidationException::withMessages(['account_email' => 'An account already uses this email.']);
        }

        $roster = $request->only(['leader_code', 'supervisor_ids', 'team_member_ids']);
        $code = $membership->member_code;
        match ($data['account_role']) {
            'leader' => $roster['leader_code'] = $code,
            'supervisor' => $roster['supervisor_ids'] = $code,
            'member' => $roster['team_member_ids'] = implode(', ', array_filter([$roster['team_member_ids'] ?? null, $code])),
        };

        $message = 'Account created and added to the team form. Password setup email sent.';
        try {
            $user = $membership->user;
            $user->sendPasswordResetNotification(Password::broker()->createToken($user));
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            $message = 'Account created and added to the team form. The password setup email could not be sent. The innovator can use Forgot password to request a new link.';
        }

        return redirect()->route('filament.admin.resources.idea-submissions.create.team')
            ->withInput($roster)
            ->with('team_account_status', $message);
    }
}
