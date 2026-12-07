<?php

namespace App\Http\Controllers\Researcher;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ResearcherWelcome;
use App\Support\RegistrationHistory;
use App\Support\ResearchTaxonomy;
use App\Support\RoleRedirector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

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

        if ($request->user()?->isResearcher()) {
            return redirect()->route('researcher.profile');
        }

        return view('researcher.auth.register', [
            'category' => $request->query('category'),
            'savedProfile' => $request->user()?->registrationProfile() ?? [],
            'departments' => ResearchTaxonomy::registrationDepartments(),
        ]);
    }

    public function register(Request $request)
    {
        $account = $request->user();
        $email = null;
        if ($account?->isResearcher()) {
            return redirect()->route('researcher.profile');
        }

        if (! $account && is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }

        if (! $account) {
            $email = $request->validate(['email' => ['required', 'email:rfc', 'max:180']])['email'];

            if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return $this->signInToRegister($email);
            }
        }

        $isUgv = $request->input('affiliation') === 'ugv';
        $memberType = $request->input('member_type');
        $accountRules = $account ? [] : [
            'name' => ['required', 'string', 'max:150'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
        $data = $request->validate($accountRules + [
            'affiliation' => ['required', Rule::in(['ugv', 'external', 'partner'])],
            'member_type' => ['exclude_unless:affiliation,ugv', 'required', Rule::in(['faculty', 'student'])],
            'designation' => [Rule::excludeIf(! $isUgv || $memberType !== 'faculty'), 'required', 'string', 'max:150'],
            'student_id' => [Rule::excludeIf(! $isUgv || $memberType !== 'student'), 'required', 'string', 'max:60'],
            'department' => ['exclude_unless:affiliation,ugv', 'required', 'string', 'max:120'],
            'organization' => ['exclude_unless:affiliation,partner', 'required', 'string', 'max:255'],
            'google_scholar' => ['nullable', 'url:http,https', 'max:255'],
            'orcid' => ['nullable', 'string', 'max:80'],
            'researchgate' => ['nullable', 'url:http,https', 'max:255'],
            'profile_website' => ['nullable', 'url:http,https', 'max:255'],
            'website' => ['nullable', 'size:0'],   // honeypot
        ] + RegistrationHistory::rules());

        $user = DB::transaction(function () use ($account, $data, $email) {
            $user = $account ? User::lockForUpdate()->findOrFail($account->id) : User::query()->createOrFirst(
                ['email' => $email],
                ['name' => $data['name'], 'password' => $data['password'], 'role' => User::RESEARCHER],
            );
            if (! $account && ! $user->wasRecentlyCreated) {
                return null;
            }
            if ($account && $user->isResearcher()) {
                return $user;
            }

            $profile = $user->profile();
            $saved = $account ? $user->registrationProfile() : [];
            $details = [
                'affiliation' => $data['affiliation'],
                'member_type' => $data['member_type'] ?? null,
                'designation' => $data['designation'] ?? null,
                'student_id' => $data['student_id'] ?? null,
                'department' => $data['department'] ?? null,
                'organization' => $data['organization'] ?? null,
                'google_scholar' => $data['google_scholar'] ?? null,
                'orcid' => $data['orcid'] ?? null,
                'researchgate' => $data['researchgate'] ?? null,
                'website' => $data['profile_website'] ?? null,
                'education' => array_values($data['education'] ?? $saved['education'] ?? []),
                'occupations' => array_values($data['occupations'] ?? $saved['occupations'] ?? []),
                'experience' => array_values($data['experience'] ?? $saved['experience'] ?? []),
                'phone' => $saved['phone'] ?? null,
                'biography' => $saved['bio'] ?? null,
            ];
            $profile->update(collect($details)
                ->filter(fn ($value, $key) => filled($value) && blank($profile->{$key}))
                ->all());

            if ($account) {
                $user->researcher_enrolled = true;
                $user->save();
            }

            DB::afterCommit(function () use ($user): void {
                try {
                    $user->notify(new ResearcherWelcome);
                } catch (TransportExceptionInterface $exception) {
                    report($exception);
                }
            });

            return $user;
        });

        if ($user === null) {
            return $this->signInToRegister($email);
        }

        $request->session()->flash('researcher_registered', true);

        if ($account) {
            $account->refresh();

            return $user->profile()->completion() < 100
                ? redirect()->route('researcher.profile')->with('complete_portal_profile', true)
                : redirect()->route('researcher.dashboard');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->route('researcher.dashboard');
    }

    private function signInToRegister(string $email)
    {
        return redirect()->route('login', ['from' => 'researcher-registration'])
            ->with('status', __('portals.sign_in_to_join'))
            ->withInput(['email' => $email]);
    }

    public function showLogin(Request $request)
    {
        $destination = match ($request->query('from')) {
            'researcher-registration' => 'researcher.register.account',
            'submit-idea' => 'ideas.create',
            'research-proposal' => 'researcher.proposals.create',
            default => null,
        };

        if ($destination) {
            $request->session()->put('url.intended', route($destination));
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

        return redirect('/');
    }
}
