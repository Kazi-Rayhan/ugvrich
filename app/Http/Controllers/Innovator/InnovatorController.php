<?php

namespace App\Http\Controllers\Innovator;

use App\Http\Controllers\Controller;
use App\Models\IdeaSubmission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * The innovator side of the site: choosing a password from the emailed link,
 * the dashboard of one's own ideas, and signing out.
 *
 * Accounts are not registered here. One is made when somebody submits an
 * idea (IdeaSubmissionController), and the email it sends leads to setPassword.
 */
class InnovatorController extends Controller
{
    /** The innovator's ideas, each with where it has got to on the journey. */
    public function dashboard(Request $request, ?int $idea = null)
    {
        $user = $request->user();
        $ideas = $user->ideaSubmissions()->get();
        $selected = $idea === null ? $ideas->first() : $ideas->find($idea);
        abort_if($idea !== null && $selected === null, 404);

        return view('innovator.dashboard', [
            'user' => $user,
            'ideas' => $ideas,
            'idea' => $selected,
            'messages' => $selected?->messages()->where('kind', 'message')->oldest()->get() ?? collect(),
            'stages' => \App\Support\Vocabulary::all('idea_stages'),
        ]);
    }

    public function message(Request $request, int $idea)
    {
        $record = $request->user()->ideaSubmissions()->findOrFail($idea);
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);
        $record->messages()->create($data + ['from_team' => false]);

        return redirect()->route('innovator.ideas.show', $record)->withFragment('messages');
    }

    public function paper(Request $request, int $idea, string $paper)
    {
        $record = $request->user()->ideaSubmissions()->findOrFail($idea);
        $disk = 'local';
        if ($paper === 'original') {
            $disk = 'public';
            $file = $record->document ? ['path' => $record->document, 'name' => basename($record->document)] : null;
        } elseif ($paper === 'letter') {
            $file = $record->details['signed_letter'] ?? null;
        } else {
            abort_unless(ctype_digit($paper), 404);
            $file = $record->details['attachments'][$paper] ?? null;
        }
        abort_unless($file && Storage::disk($disk)->exists($file['path']), 404);

        return Storage::disk($disk)->download($file['path'], $file['name']);
    }

    public function profile(Request $request)
    {
        return view('innovator.settings', ['user' => $request->user(), 'section' => 'profile']);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'extracurricular_activities' => ['nullable', 'string', 'max:2000'],
        ]);
        $user = $request->user();
        DB::transaction(function () use ($data, $user) {
            $user->update(['name' => $data['name']]);
            $user->profile()->update([
                'phone' => $data['phone'] ?? null,
                'extracurricular_activities' => $data['extracurricular_activities'] ?? null,
            ]);
        });

        return back()->with('saved', __('innovator.workspace.profile_saved'));
    }

    public function security(Request $request)
    {
        return view('innovator.settings', ['user' => $request->user(), 'section' => 'security']);
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', PasswordRule::min(8)],
        ]);
        $request->user()->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();
        $request->session()->regenerate();

        return back()->with('saved', __('innovator.workspace.password_saved'));
    }

    /** The page the emailed link opens. */
    public function showSetPassword(Request $request, string $token)
    {
        return view('innovator.set-password', [
            'token' => $token,
            'email' => (string) $request->query('email'),
        ]);
    }

    public function setPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::broker('innovators')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password])->save();
                Auth::login($user, remember: true);
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('innovator.password.invalid')]);
        }

        $request->session()->regenerate();

        return redirect()->route('innovator.dashboard')->with('saved', __('innovator.password.done'));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
