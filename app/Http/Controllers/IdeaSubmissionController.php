<?php

namespace App\Http\Controllers;

use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Http\Middleware\RequireIdeaSupervisor;
use App\Models\IdeaSubmission;
use App\Models\InnovationArea;
use App\Models\InnovatorMembership;
use App\Models\User;
use App\Services\InnovatorIdeaTeam;
use App\Support\Money;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Ideas submitted through the Startup & Incubation page. They enter the
 * journey at its first stage and are triaged from the admin panel.
 */
class IdeaSubmissionController extends Controller
{
    private const ADMIN_TEAM = 'admin_idea_submission_team';

    public function adminTeam(Request $request)
    {
        return view('pages.admin-idea-team', [
            'selectedIds' => $request->session()->get(self::ADMIN_TEAM.'.'.$request->user()->id, []),
        ]);
    }

    public function saveAdminTeam(Request $request, InnovatorIdeaTeam $teams)
    {
        $input = $request->validate(InnovatorIdeaTeam::RULES + [
            'leader_code' => ['required', 'string', 'max:800'],
        ]);
        $leader = $this->findAdminLeader($input['leader_code']);
        if (! $leader) {
            throw ValidationException::withMessages(['leader_code' => 'Enter a valid innovator membership ID for the team leader.']);
        }

        $roster = $teams->resolveSubmissionTeam($input, $leader);
        $request->session()->put(self::ADMIN_TEAM.'.'.$request->user()->id, [
            'token' => (string) Str::uuid(),
            'leader_code' => $leader->innovatorMembership->member_code,
            'leader_id' => $leader->id,
            'supervisor_ids' => $roster->where('assignment_role', 'supervisor')
                ->where('user_id', '!=', $leader->id)->first()?->member_code,
            'team_member_ids' => $roster->where('assignment_role', 'member')->pluck('member_code')->implode(', '),
        ]);

        return redirect()->route('filament.admin.resources.idea-submissions.create.proposal');
    }

    public function adminCreate(Request $request)
    {
        $team = $request->session()->get(self::ADMIN_TEAM.'.'.$request->user()->id, []);
        $leader = $this->findAdminLeader($team['leader_code'] ?? '');
        if (! $leader || $leader->id !== $team['leader_id']) {
            return redirect()->route('filament.admin.resources.idea-submissions.create.team');
        }

        return view('pages.submit-idea', [
            'innovator' => $leader,
            'profileFields' => $this->submissionProfile($leader),
            'areas' => $this->submissionAreas(),
            'adminTeamToken' => $team['token'],
        ]);
    }

    public function adminStore(Request $request, InnovatorIdeaTeam $teams)
    {
        $key = self::ADMIN_TEAM.'.'.$request->user()->id;
        $team = $request->session()->get($key, []);
        $leader = $this->findAdminLeader($team['leader_code'] ?? '');
        if (! $leader || $leader->id !== $team['leader_id'] || $request->input('team_token') !== $team['token']) {
            return redirect()->route('filament.admin.resources.idea-submissions.create.team')
                ->withErrors(['leader_code' => 'Confirm the team before submitting the proposal.']);
        }

        try {
            $roster = $teams->resolveSubmissionTeam($team, $leader);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('filament.admin.resources.idea-submissions.create.team'));
        }

        $idea = $this->saveSubmission($request, $teams, $leader, $roster, wizard: true);
        $request->session()->forget($key);

        return redirect()->to($request->user()->can('view', $idea)
            ? IdeaSubmissionResource::getUrl('view', ['record' => $idea], panel: 'admin')
            : IdeaSubmissionResource::getUrl('index', panel: 'admin'));
    }

    private function findAdminLeader(string $code): ?User
    {
        return InnovatorMembership::query()->where('member_code', Str::upper(trim($code)))->first()?->user;
    }

    public function create(Request $request, Site $site)
    {
        if (! $site->ideasOpen()) {
            return view('pages.ideas-closed');
        }

        $innovator = $request->user();

        return view('pages.submit-idea', [
            'innovator' => $innovator,
            'profileFields' => $this->submissionProfile($innovator),
            'areas' => $this->submissionAreas(),
        ]);
    }

    public function store(Request $request, Site $site, InnovatorIdeaTeam $teams)
    {
        $wizard = $request->boolean('wizard');
        $user = $request->user();
        if (! $user) {
            return redirect()->setIntendedUrl(route('ideas.create'))->route('login');
        }

        // Respect the submission window before validating or storing files.
        if (! $site->ideasOpen()) {
            return redirect()->route('ideas.create');
        }
        $roster = $request->attributes->get(RequireIdeaSupervisor::class) ?? collect();
        $idea = $this->saveSubmission($request, $teams, $user, $roster, $wizard);
        $request->session()->forget([
            InnovatorIdeaTeam::PENDING_SUPERVISORS.'.'.$user->id,
            InnovatorIdeaTeam::PENDING_MEMBERS.'.'.$user->id,
        ]);

        return redirect()
            ->route('ideas.thanks')
            ->with('idea_submission', [
                'id' => $idea->id,
                'reference' => $idea->reference,
                'name' => $idea->name,
                'title' => $idea->title,
                'email' => $idea->email,
                'account' => 'existing',
            ]);
    }

    private function saveSubmission(Request $request, InnovatorIdeaTeam $teams, User $user, Collection $roster, bool $wizard): IdeaSubmission
    {
        $request->merge($wizard ? $this->submissionProfile($user) : ['email' => $user->email]);
        $areas = $wizard ? $this->submissionAreas() : [];
        if ($wizard && is_array($request->input('items'))) {
            $request->merge(['items' => array_filter($request->input('items'), fn ($item) => ! is_array($item) || collect($item)->contains(fn ($value) => $value !== null && $value !== '')
            )]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],          // a person or a team
            'email' => ['required', 'email:rfc', 'max:180'],
            'phone' => ['required', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:200'],
            'role' => ['nullable', Rule::in(array_keys(config('rich.idea_roles')))],
            'website' => ['nullable', 'size:0'], // honeypot
        ] + ($wizard ? [
            'department' => ['nullable', Rule::in(array_keys(config('rich.departments')))],
            'student_id' => ['exclude_unless:role,student', 'nullable', 'string', 'max:60'],
            'designation' => ['exclude_unless:role,staff', 'nullable', 'string', 'max:150'],
            'team_name' => ['nullable', 'string', 'max:150'],
            'area' => ['required', 'string', Rule::in(array_keys($areas))],
            'problem' => ['required', 'string', 'max:10000'],
            'solution' => ['required', 'string', 'max:10000'],
            'beneficiaries' => ['nullable', 'string', 'max:2000'],
            'novelty' => ['nullable', 'string', 'max:2000'],
            'progress' => ['nullable', Rule::in(['Only an idea', 'Drawing / design', 'Small model', 'Working prototype'])],
            'video_url' => ['nullable', 'url:http,https', 'max:2048'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf'],
            'signed_letter' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf'],
            'letter_text' => ['nullable', 'string', 'max:30000'],
            'expected_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
            'items' => ['exclude_with:expected_amount', 'nullable', 'array', 'max:20'],
            'items.*' => ['array:name,quantity,price'],
            'items.*.name' => ['required', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99999'],
            'items.*.price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
            'build_time' => ['nullable', Rule::in(['1 month', '2 months', '3 months', '6 months', '12 months', 'More than 12 months'])],
            'help' => ['nullable', 'array', 'max:4'],
            'help.*' => ['required', 'distinct', Rule::in(['Money', 'Lab / workshop', 'Expert guide', 'Patent help'])],
            'own_idea' => ['accepted'],
            'contact' => ['accepted'],
            'profit_share' => ['accepted'],
        ] : [
            'category' => ['required', Rule::in(array_keys(config('rich.idea_categories')))],
            'document' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,ppt,pptx,zip,png,jpg,jpeg'],
        ]), [
            'document.required' => __('site.ideas.file_required'),
            'website.size' => 'Submission rejected.',
        ]);

        unset($data['website']);

        $stored = [];
        $disk = $wizard ? 'local' : 'public';
        try {
            if ($wizard) {
                $details = [];
                foreach (['student_id', 'designation', 'team_name', 'area', 'novelty', 'progress', 'video_url', 'items', 'build_time', 'help', 'own_idea', 'contact', 'profit_share'] as $key) {
                    if (array_key_exists($key, $data)) {
                        $details[$key] = $data[$key];
                        unset($data[$key]);
                    }
                }
                if (isset($data['expected_amount'])) {
                    $details['requested_amount_paisa'] = Money::toMinor($data['expected_amount']);
                    unset($details['items']);
                } elseif (isset($details['items'])) {
                    $details['items'] = array_values($details['items']);
                }
                unset($data['expected_amount']);
                $details['area_name'] = $areas[$details['area']];
                $details['attachments'] = [];
                foreach ($data['attachments'] ?? [] as $file) {
                    $path = $file->store('idea-submissions', $disk);
                    throw_unless($path, new \RuntimeException('Unable to store idea attachment.'));
                    $stored[] = $path;
                    $details['attachments'][] = ['path' => $path, 'name' => $file->getClientOriginalName()];
                }
                if ($signedLetter = $data['signed_letter'] ?? null) {
                    $path = $signedLetter->store('idea-submissions', $disk);
                    throw_unless($path, new \RuntimeException('Unable to store signed proposal letter.'));
                    $stored[] = $path;
                    $details['signed_letter'] = ['path' => $path, 'name' => $signedLetter->getClientOriginalName()];
                } elseif (isset($data['letter_text'])) {
                    $details['letter_text'] = $data['letter_text'];
                }
                unset($data['attachments'], $data['signed_letter'], $data['letter_text']);
                $data['details'] = $details;
                $data['category'] = $details['area'] === 'other' ? 'other' : 'engineering';
                $data['resources_needed'] = implode(', ', $details['help'] ?? []);
            } else {
                $path = $request->file('document')->store('idea-submissions', $disk);
                throw_unless($path, new \RuntimeException('Unable to store idea document.'));
                $stored[] = $path;
                $data['document'] = $path;
            }

            [$idea, $added] = DB::transaction(function () use ($user, $data, $teams, $roster) {
                $idea = IdeaSubmission::create($data + ['user_id' => $user->id, 'team_leader_id' => $user->id]);

                return [$idea, $teams->attach($idea, $roster)];
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($stored);
            throw $e;
        }

        $teams->notify($idea, $added->where('user_id', '!=', $user->id));

        return $idea;
    }

    private function submissionAreas(): array
    {
        return InnovationArea::active()->orderBy('sort_order')->orderBy('id')->get()
            ->mapWithKeys(fn (InnovationArea $area) => [$area->slug => $area->name])
            ->all() + ['other' => __('innovator.submit.other_area')];
    }

    public function attachment(Request $request, IdeaSubmission $idea, string $index)
    {
        abort_unless($request->user()?->can('viewAny', IdeaSubmission::class)
            && $request->user()->can('view', $idea), 403);
        $attachment = $index === 'letter'
            ? ($idea->details['signed_letter'] ?? null)
            : ($idea->details['attachments'][$index] ?? null);
        abort_unless($attachment && Storage::disk('local')->exists($attachment['path']), 404);

        return Storage::disk('local')->download($attachment['path'], $attachment['name']);
    }

    public function thanks()
    {
        $submission = session('idea_submission');
        if (! $submission) {
            return redirect()->route('startup');
        }

        $user = auth()->user();
        if ($user && isset($submission['id']) && IdeaSubmission::ledBy($user)->whereKey($submission['id'])->exists()) {
            return redirect()->route('innovator.ideas.team.show', $submission['id'])
                ->with('saved', __('site.thanks.idea_title'));
        }

        return view('pages.idea-thanks', [
            'submission' => $submission,
        ]);
    }

    private function submissionProfile(User $user): array
    {
        $profile = $user->registrationProfile();
        $departments = config('rich.departments');
        $savedDepartment = $profile['department'] ?? '';
        $department = array_key_exists($savedDepartment, $departments)
            ? $savedDepartment
            : array_search($savedDepartment, $departments, true);

        return array_filter([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $profile['phone'],
            'role' => match ($profile['member_type']) {
                'faculty', 'lecturer' => 'staff',
                'student' => 'student',
                default => null,
            },
            'department' => $department ?: null,
            'student_id' => $profile['student_id'],
            'designation' => $profile['designation'],
        ], static fn ($value): bool => filled($value));
    }
}
