<?php

namespace App\Http\Controllers\Researcher;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RegistrationHistory;
use App\Support\RoleRedirector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Researcher registration and shared account sign-in.
 *
 * Built on the framework's own `web` guard and the existing `users` table —
 * no second authentication system, and no package. The shared public sign-in
 * sends researchers to the portal and other accounts to the admin dashboard.
 *
 * Registration captures affiliation alongside the account. Researchers
 * complete the rest of their academic profile from the dashboard.
 */
class AuthController extends Controller
{
    public function showRegister(Request $request)
    {
        if ($request->boolean('choose')) {
            return view('researcher.auth.registration-paths');
        }

        return view('researcher.auth.register', ['category' => $request->query('category')]);
    }

    public function register(Request $request)
    {
        $isUgv = $request->input('affiliation') === 'ugv';
        $memberType = $request->input('member_type');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:180', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'affiliation' => ['required', Rule::in(['ugv', 'external', 'partner'])],
            'member_type' => ['exclude_unless:affiliation,ugv', 'required', Rule::in(['faculty', 'student'])],
            'designation' => [Rule::excludeIf(! $isUgv || $memberType !== 'faculty'), 'required', 'string', 'max:150'],
            'student_id' => [Rule::excludeIf(! $isUgv || $memberType !== 'student'), 'required', 'string', 'max:60'],
            'organization' => ['exclude_unless:affiliation,partner', 'required', 'string', 'max:255'],
            'website' => ['nullable', 'size:0'],   // honeypot
        ] + RegistrationHistory::rules());

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => User::RESEARCHER,
            ]);
            $user->researcherProfile()->create([
                'affiliation' => $data['affiliation'],
                'member_type' => $data['member_type'] ?? null,
                'designation' => $data['designation'] ?? null,
                'student_id' => $data['student_id'] ?? null,
                'organization' => $data['organization'] ?? null,
                'education' => array_values($data['education'] ?? []),
                'occupations' => array_values($data['occupations'] ?? []),
                'experience' => array_values($data['experience'] ?? []),
            ]);

            return $user;
        });

        Auth::login($user, remember: true);

        $request->session()->regenerate();

        return redirect()->route('researcher.dashboard')->with('welcome', true);
    }

    public function showLogin(Request $request)
    {
        if ($request->query('from') === 'submit-idea') {
            $request->session()->put('url.intended', route('ideas.create'));
        }

        return view('researcher.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email:rfc'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('researcher.auth.failed')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(RoleRedirector::pathFor(Auth::user()));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('research');
    }
}
