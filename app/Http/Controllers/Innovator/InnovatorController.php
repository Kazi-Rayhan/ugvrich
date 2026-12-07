<?php

namespace App\Http\Controllers\Innovator;

use App\Http\Controllers\Controller;
use App\Models\IdeaSubmission;
use App\Models\User;
use App\Notifications\IdeaApproved;
use App\Notifications\IdeaOwnerPortalMessage;
use App\Notifications\IdeaRequestedAmountChanged;
use App\Notifications\IdeaTimelineReviewed;
use App\Notifications\InnovatorIdeaAssigned;
use App\Services\InnovatorIdeaTeam;
use App\Support\Money;
use App\Support\Vocabulary;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * The innovator side of the site: choosing a password from the emailed link,
 * the dashboard of one's own ideas, and signing out.
 *
 * Password setup links issued to earlier submitters remain valid.
 */
class InnovatorController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $portfolio = IdeaSubmission::visibleToInnovator($user)->get(['id', 'stage', 'status', 'details']);
        $stageCounts = $portfolio->countBy(fn (IdeaSubmission $record) => $record->boardStage());

        return view('innovator.dashboard', [
            'user' => $user,
            'stages' => Vocabulary::all('idea_stages'),
            'stageCounts' => $stageCounts,
            'ideaCount' => $portfolio->count(),
            'signedCount' => $portfolio->filter(fn (IdeaSubmission $record) => $record->hasTimelineAccess())->count(),
            'phaseCount' => $portfolio->sum(fn (IdeaSubmission $record) => count($record->timelinePhases())),
            'completedPhases' => $portfolio->sum(fn (IdeaSubmission $record) => $record->completedPhaseCount()),
        ] + $this->notificationSummary($user, $portfolio->modelKeys()));
    }

    public function ideas(Request $request)
    {
        $user = $request->user();
        $visible = IdeaSubmission::visibleToInnovator($user);
        $ideaIds = (clone $visible)->pluck('id')->all();
        $ideas = $visible->with(['team' => fn ($team) => $team->where('users.id', $user->id)])
            ->latest()->orderByDesc('id')->paginate(10);

        return view('innovator.ideas', [
            'user' => $user,
            'ideas' => $ideas,
            'stages' => Vocabulary::all('idea_stages'),
            'unreadTeamNotifications' => $this->teamNotifications($user, $ideaIds)->whereNull('read_at')->count(),
        ]);
    }

    public function showIdea(Request $request, int $idea)
    {
        $user = $request->user();
        $visible = IdeaSubmission::visibleToInnovator($user);
        $selected = (clone $visible)->findOrFail($idea);
        $ownsIdea = (int) $selected->user_id === (int) $user->id;

        return view('innovator.idea-detail', [
            'user' => $user,
            'idea' => $selected,
            'ownsIdea' => $ownsIdea,
            'leadsIdea' => $selected->isLedBy($user),
            'messages' => $ownsIdea ? $selected->messages()->where('kind', 'message')->oldest()->get() : collect(),
            'team' => $selected->team()->orderBy('users.name')->get(),
            'stages' => Vocabulary::all('idea_stages'),
        ] + $this->notificationSummary($user, $visible->pluck('id')->all()));
    }

    private function notificationSummary(User $user, array $ideaIds): array
    {
        $unread = $this->teamNotifications($user, $ideaIds)->whereNull('read_at');

        return [
            'latestTeamNotification' => (clone $unread)->first(),
            'unreadTeamNotifications' => $unread->count(),
        ];
    }

    public function notifications(Request $request)
    {
        $user = $request->user();
        $ideaIds = IdeaSubmission::visibleToInnovator($user)->pluck('id')->all();
        $notifications = $this->teamNotifications($user, $ideaIds);

        return view('innovator.notifications', [
            'user' => $user,
            'notifications' => (clone $notifications)->simplePaginate(12),
            'unreadTeamNotifications' => $notifications->whereNull('read_at')->count(),
        ]);
    }

    public function markNotificationsRead(Request $request)
    {
        $user = $request->user();
        $ideaIds = IdeaSubmission::visibleToInnovator($user)->pluck('id')->all();
        $this->teamNotifications($user, $ideaIds)->reorder()->whereNull('read_at')->update(['read_at' => now()]);

        return redirect()->route('innovator.notifications')->with('saved', __('innovator.inbox.marked_read'));
    }

    private function teamNotifications(User $user, array $ideaIds): MorphMany
    {
        return $user->notifications()
            ->whereIn('type', [InnovatorIdeaAssigned::class, IdeaRequestedAmountChanged::class, IdeaApproved::class, IdeaTimelineReviewed::class, IdeaOwnerPortalMessage::class])
            ->whereIn('data->idea_id', $ideaIds)
            ->orderByDesc('data->verified')
            ->orderByDesc('data->agreement_signed')
            ->orderByDesc('id');
    }

    public function saveTimeline(Request $request, int $idea)
    {
        $ideas = IdeaSubmission::visibleToInnovator($request->user());
        $record = (clone $ideas)->findOrFail($idea);
        abort_unless($record->canEditTimelineAsTeam(), 403);

        $destination = route('innovator.ideas.show', $record).'#project-timeline';
        try {
            $data = $request->validate([
                'timeline_version' => ['required', 'string', 'size:64'],
                'phases' => ['required', 'array', 'list', 'min:1', 'max:12'],
                'phases.*' => ['required', 'array:title,start_date,end_date,milestone,amount,amount_description'],
                'phases.*.title' => ['required', 'string', 'max:100'],
                'phases.*.start_date' => ['required', 'date_format:Y-m-d'],
                'phases.*.end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:phases.*.start_date'],
                'phases.*.milestone' => ['nullable', 'string', 'max:500'],
                'phases.*.amount' => ['nullable', 'regex:/\A[0-9]{1,12}(?:\.[0-9]{1,2})?\z/'],
                'phases.*.amount_description' => ['nullable', 'string', 'max:500'],
            ]);

            foreach ($data['phases'] as &$phase) {
                if (isset($phase['amount'])) {
                    $phase['amount'] = Money::fromMinor(Money::toMinor($phase['amount']));
                }
            }
            unset($phase);

            $saved = DB::transaction(function () use ($ideas, $idea, $data): bool {
                $record = $ideas->lockForUpdate()->findOrFail($idea);
                abort_unless($record->canEditTimelineAsTeam(), 403);
                if (! hash_equals($record->timelineVersion(), $data['timeline_version'])) {
                    return false;
                }
                $completed = $record->completedPhaseCount();
                $withOptionalFields = fn (array $phase) => $phase + ['milestone' => null, 'amount' => null, 'amount_description' => null];
                if (array_map($withOptionalFields, array_slice($data['phases'], 0, $completed))
                    != array_map($withOptionalFields, array_slice($record->timelinePhases(), 0, $completed))) {
                    throw ValidationException::withMessages(['phases' => __('innovator.timeline.completed_locked')]);
                }
                $record->update(['details' => array_replace($record->details ?? [], ['timeline_phases' => $data['phases']])]);

                return true;
            });
        } catch (ValidationException $exception) {
            throw $exception->errorBag('timeline')->redirectTo($destination);
        }

        return redirect($destination)->with($saved ? 'timeline_saved' : 'timeline_conflict', true);
    }

    public function confirmTimeline(Request $request, int $idea)
    {
        $version = $request->validate(['version' => ['required', 'string', 'size:64']])['version'];
        $confirmed = DB::transaction(function () use ($request, $idea, $version): bool {
            $record = IdeaSubmission::visibleToInnovator($request->user())->lockForUpdate()->findOrFail($idea);
            abort_unless($record->isApproved(), 403);
            if ($record->timelineReviewStatus() !== 'awaiting_team' || ! hash_equals($record->timelineVersion(), $version)) {
                return false;
            }

            $details = $record->details;
            $details['timeline_review']['status'] = 'team_confirmed';
            $details['timeline_review']['confirmed_by'] = $request->user()->id;
            $details['timeline_review']['confirmed_at'] = now()->toDateTimeString();
            $record->update(['details' => $details]);
            $record->messages()->create([
                'kind' => 'decision', 'body' => 'Timeline revision confirmed by '.$request->user()->name.'.', 'from_team' => false,
            ]);

            return true;
        });

        return redirect()->route('innovator.ideas.show', $idea)->withFragment('project-timeline')
            ->with($confirmed ? 'timeline_confirmed' : 'timeline_conflict', true);
    }

    public function completePhase(Request $request, int $idea, int $phase)
    {
        $version = $request->input('version');
        $completed = DB::transaction(function () use ($request, $idea, $phase, $version): bool {
            $record = IdeaSubmission::ledBy($request->user())->lockForUpdate()->findOrFail($idea);
            abort_unless($record->hasTimelineAccess(), 403);
            if ($phase !== $record->completedPhaseCount() || $record->currentPhase() === null
                || ! is_string($version) || ! hash_equals($record->currentPhaseVersion(), $version)) {
                return false;
            }

            $record->update(['details' => array_replace($record->details, ['timeline_completed_count' => $phase + 1])]);

            return true;
        });

        return redirect()->route('innovator.ideas.show', $idea)->withFragment('project-timeline')
            ->with('phase_completion_message', $completed ? 'innovator.timeline.phase_completed' : 'innovator.timeline.phase_changed');
    }

    public function showTeam(Request $request, int $idea)
    {
        $user = $request->user();
        $record = IdeaSubmission::visibleToInnovator($user)->findOrFail($idea);
        abort_unless($record->isLedBy($user), 403);

        return view('innovator.assign-team', [
            'user' => $user,
            'idea' => $record,
            'team' => $record->team()->orderBy('users.name')->get(),
        ]);
    }

    public function showSubmissionSupervisors(Request $request)
    {
        $user = $request->user();
        return view('innovator.assign-team', [
            'user' => $user,
            'idea' => null,
            'selectedIds' => [
                'supervisor_ids' => $request->session()->get(InnovatorIdeaTeam::PENDING_SUPERVISORS.'.'.$user->id),
                'team_member_ids' => $request->session()->get(InnovatorIdeaTeam::PENDING_MEMBERS.'.'.$user->id),
            ],
        ]);
    }

    public function selectSubmissionSupervisors(Request $request, InnovatorIdeaTeam $teams)
    {
        $user = $request->user();
        try {
            $input = $request->validate(InnovatorIdeaTeam::RULES);
            $roster = $teams->resolveSubmissionTeam($input, $user);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('innovator.ideas.supervisors'));
        }

        $request->session()->put([
            InnovatorIdeaTeam::PENDING_SUPERVISORS.'.'.$user->id => $roster->where('assignment_role', 'supervisor')
                ->where('user_id', '!=', $user->id)->first()?->member_code,
            InnovatorIdeaTeam::PENDING_MEMBERS.'.'.$user->id => $roster->where('assignment_role', 'member')->pluck('member_code')->implode(', '),
        ]);

        return redirect()->route('innovator.ideas.create');
    }

    public function addTeam(Request $request, int $idea, InnovatorIdeaTeam $teams)
    {
        $user = $request->user();
        $record = IdeaSubmission::visibleToInnovator($user)->findOrFail($idea);
        abort_unless($record->isLedBy($user), 403);
        $roster = $teams->resolve($request->validate(InnovatorIdeaTeam::RULES), $user);
        $added = DB::transaction(function () use ($record, $roster, $teams, $user) {
            $locked = IdeaSubmission::lockForUpdate()->findOrFail($record->id);
            abort_unless($locked->isLedBy($user), 403);
            if ($supervisor = $roster->firstWhere('assignment_role', 'supervisor')) {
                $existing = $locked->team()->wherePivot('team_role', 'supervisor')->pluck('users.id');
                if ($existing->isNotEmpty() && ! $existing->contains($supervisor->user_id)) {
                    throw ValidationException::withMessages(['supervisor_ids' => __('innovator.membership.supervisor_already_assigned')]);
                }
            }
            $added = $teams->attach($locked, $roster);
            if ($locked->isApproved() && $added->isNotEmpty()) {
                Notification::sendNow($added->pluck('user'), new IdeaApproved($locked, agreementSigned: $locked->hasTimelineAccess()));
            }

            return $added;
        });
        $teams->notify($record, $added);

        return redirect()->route('innovator.ideas.team.show', $record)
            ->with('saved', __($added->isEmpty() ? 'innovator.membership.no_team_changes' : 'innovator.membership.team_saved'));
    }

    public function transferLeadership(Request $request, int $idea)
    {
        $user = $request->user();
        $record = IdeaSubmission::visibleToInnovator($user)->findOrFail($idea);
        abort_unless($record->isLedBy($user), 403);
        $data = $request->validate(['leader_id' => ['required', 'integer']]);

        DB::transaction(function () use ($record, $user, $data) {
            $locked = IdeaSubmission::lockForUpdate()->findOrFail($record->id);
            abort_unless($locked->isLedBy($user), 403);

            $successor = $locked->team()->wherePivot('team_role', 'member')->find($data['leader_id']);
            if (! $successor || $successor->is($user)) {
                throw ValidationException::withMessages(['leader_id' => __('innovator.membership.transfer_invalid')]);
            }

            $wasSupervisor = $locked->team()->wherePivot('team_role', 'supervisor')->whereKey($user->id)->exists();
            $locked->team()->syncWithoutDetaching([
                $user->id => ['team_role' => $wasSupervisor ? 'supervisor' : 'member'],
                $successor->id => ['team_role' => 'leader'],
            ]);
            $locked->update(['team_leader_id' => $successor->id]);
        });

        return redirect()->route('innovator.ideas.show', $record)
            ->with('saved', __('innovator.membership.leadership_transferred'));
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
        $record = IdeaSubmission::visibleToInnovator($request->user())->findOrFail($idea);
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

        return redirect('/');
    }
}
