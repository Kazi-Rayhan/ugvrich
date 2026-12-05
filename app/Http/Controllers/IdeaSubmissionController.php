<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequireIdeaSupervisor;
use App\Models\IdeaSubmission;
use App\Models\InnovationArea;
use App\Models\User;
use App\Notifications\SetInnovatorPassword;
use App\Services\InnovatorIdeaTeam;
use App\Support\Money;
use App\Support\Site;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Ideas submitted through the Startup & Incubation page. They enter the
 * journey at its first stage and are triaged from the admin panel.
 */
class IdeaSubmissionController extends Controller
{
    public function create(Request $request, Site $site)
    {
        if (! $site->ideasOpen()) {
            return view('pages.ideas-closed');
        }

        $innovator = $request->user();

        return view('pages.submit-idea', [
            'innovator' => $innovator,
            'innovatorPhone' => $innovator->researcherProfile
                ? $innovator->researcherProfile->phone
                : $innovator->ideaSubmissions()->value('phone'),
            'areas' => $this->submissionAreas(),
        ]);
    }

    public function store(Request $request, Site $site, InnovatorIdeaTeam $teams)
    {
        $wizard = $request->boolean('wizard');
        $user = $request->user();
        if ($wizard && ! $user) {
            return redirect()->setIntendedUrl(route('ideas.create'))->route('login');
        }

        // Closed: nothing is saved and no welcome email is sent.
        if (! $site->ideasOpen()) {
            return redirect()->route('ideas.create');
        }
        if ($wizard && ! $user->isInnovator()) {
            return redirect()->route('innovator.register');
        }
        if ($user?->isInnovator() && ! $user->canSubmitInnovatorIdea()) {
            return redirect()->route('innovator.dashboard')->with('saved', __('innovator.membership.submit_role_required'));
        }

        $areas = $wizard ? $this->submissionAreas() : [];
        $roster = $request->attributes->get(RequireIdeaSupervisor::class) ?? collect();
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
        if ($user?->isInnovator()) {
            $data['email'] = $user->email;
        }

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

            [$user, $isNew, $idea, $added] = DB::transaction(function () use ($request, $data, $teams, $roster) {
                [$user, $isNew] = $this->innovatorFor($request, $data);
                $idea = IdeaSubmission::create($data + ['user_id' => $user?->id]);

                return [$user, $isNew, $idea, $teams->attach($idea, $roster)];
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($stored);
            throw $e;
        }

        $teams->notify($idea, $added);
        if ($wizard && $added->isNotEmpty()) {
            $request->session()->forget([
                InnovatorIdeaTeam::PENDING_SUPERVISORS.'.'.$user->id,
                InnovatorIdeaTeam::PENDING_MEMBERS.'.'.$user->id,
            ]);
        }

        // A new account gets the link to choose its password. Mail trouble is
        // reported, never allowed to lose the idea that was just submitted.
        $linkSent = false;
        if ($isNew) {
            try {
                $user->notify(new SetInnovatorPassword(Password::broker('innovators')->createToken($user), $idea->title));
                $linkSent = true;
            } catch (Throwable $e) {
                report($e);
            }

            // The account was made by this very submission, so its owner is the
            // person here: sign them in, and the thank-you page can open their
            // dashboard straight away. (An existing account is never signed in
            // this way — knowing an email must not open somebody's dashboard.)
            Auth::login($user);
            $request->session()->regenerate();
        }

        return redirect()
            ->route('ideas.thanks')
            ->with('idea_submission', [
                'id' => $wizard && Auth::check() && (int) Auth::id() === (int) $idea->user_id ? $idea->id : null,
                'reference' => $idea->reference,
                'name' => $idea->name,
                'title' => $idea->title,
                'email' => $idea->email,
                'account' => match (true) {
                    $linkSent => 'new',
                    $isNew => 'new_without_email',
                    $user !== null => 'existing',
                    default => null,
                },
            ]);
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

    /**
     * The innovator account an idea belongs to, and whether it was just made.
     *
     * A signed-in innovator submits as themselves. Otherwise the email decides:
     * an innovator already registered under it gets the idea; a new address
     * becomes a new innovator account with a random password, replaced from
     * the emailed link. An address that belongs to staff or a researcher is
     * left alone, and the idea is kept without an account.
     *
     * @return array{0: ?User, 1: bool}
     */
    protected function innovatorFor(Request $request, array $data): array
    {
        if ($request->user()?->isInnovator()) {
            return [$request->user(), false];
        }

        // One account per address, whatever the capitals: compared and stored lowercase.
        $email = Str::lower($data['email']);

        $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if ($existing) {
            return [$existing->isInnovator() ? $existing : null, false];
        }

        try {
            $user = User::create([
                'name' => $data['name'],
                'email' => $email,
                'password' => Str::random(40),
                'role' => User::INNOVATOR,
            ]);
        } catch (UniqueConstraintViolationException) {
            // A second submit raced this one (a double click) and made the
            // account first: use that account, never a second one.
            $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();

            return [$existing?->isInnovator() ? $existing : null, false];
        }

        return [$user, true];
    }

    public function thanks()
    {
        $submission = session('idea_submission');
        if (! $submission) {
            return redirect()->route('startup');
        }

        if (isset($submission['id']) && auth()->user()?->canLeadInnovatorIdea()) {
            $redirect = redirect()->route('innovator.ideas.team.show', $submission['id'])
                ->with('saved', __('site.thanks.idea_title'));
            if (in_array($submission['account'], ['new', 'new_without_email'], true)) {
                $redirect->with('idea_account_notice', __('innovator.thanks.'.$submission['account'], ['email' => $submission['email']]));
            }

            return $redirect;
        }

        if (isset($submission['id']) && auth()->user()?->canSuperviseInnovatorIdea()) {
            return redirect()->route('innovator.ideas.show', $submission['id'])
                ->with('saved', __('site.thanks.idea_title'));
        }

        return view('pages.idea-thanks', [
            'submission' => $submission,
        ]);
    }
}
