<?php

namespace App\Http\Controllers\Innovator;

use App\Http\Controllers\Controller;
use App\Models\InnovatorRegistrationPolicy;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class InnovatorRegistrationController extends Controller
{
    public function create()
    {
        return view('innovator.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email:rfc', 'max:180'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'member_type' => ['required', Rule::in(['student', 'lecturer'])],
            'affiliation' => ['required', Rule::in(['ugv', 'external'])],
            'team_role' => ['required', Rule::in(['leader', 'member', 'supervisor'])],
            'student_id' => ['exclude_unless:member_type,student', 'required', 'string', 'max:60'],
            'designation' => ['exclude_unless:member_type,lecturer', 'required', 'string', 'max:150'],
        ]);
        $email = Str::lower($data['email']);
        if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => __('innovator.membership.email_exists')]);
        }

        try {
            $user = DB::transaction(function () use ($data, $email) {
                $user = User::create([
                    'name' => $data['name'], 'email' => $email, 'password' => $data['password'], 'role' => User::INNOVATOR,
                ]);
                $user->profile()->update(['phone' => $data['phone']]);
                $user->innovatorMembership()->create([
                    'member_code' => 'INV-'.Str::upper((string) Str::ulid()),
                    'member_type' => $data['member_type'],
                    'affiliation' => $data['affiliation'],
                    'team_role' => $data['team_role'],
                    'student_id' => $data['student_id'] ?? null,
                    'designation' => $data['designation'] ?? null,
                    'policy_review_required' => InnovatorRegistrationPolicy::query()->exists(),
                ]);

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                throw $exception;
            }
            throw ValidationException::withMessages(['email' => __('innovator.membership.email_exists')]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('innovator.dashboard');
    }
}
