<?php

namespace App\Http\Controllers;

use App\Models\CoreArea;
use App\Models\Expert;
use App\Models\Facility;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Publication;
use App\Models\ServiceCategory;
use App\Models\Stat;
use App\Models\StudentTeam;
use App\Models\User;
use App\Support\MeetingSlots;
use App\Support\ResearchFramework;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function home()
    {
        $consultants = Expert::query()->active()->where('type', 'expert')->withSignedAgreement()
            ->with(['category', 'consultancyApplication:expert_id,user_id,name,profile_photo_path'])->orderBy('sort_order')->orderBy('id')->get();
        $innovators = User::query()->whereHas('innovatorMembership')
            ->with('innovatorMembership:user_id,designation,member_type')
            ->orderByDesc('id')->get(['id', 'name']);

        $nameKey = fn (string $name): string => Str::lower(Str::squish($name));
        $consultantsByUser = $consultants->filter(fn (Expert $expert) => $expert->consultancyApplication?->user_id !== null)
            ->keyBy('consultancyApplication.user_id');
        $consultantsByName = $consultants->groupBy(fn (Expert $expert) => $nameKey($expert->consultancyApplication?->name ?? $expert->name));
        $innovatorsByName = $innovators->countBy(fn (User $user) => $nameKey($user->name));
        $innovatorIds = array_fill_keys($innovators->modelKeys(), true);
        $portraitUrls = $consultants->mapWithKeys(fn (Expert $expert) => [
            $expert->id => match (true) {
                filled($expert->photo) && Storage::disk('public')->exists($expert->photo) => Storage::disk('public')->url($expert->photo),
                filled($expert->consultancyApplication?->profile_photo_path)
                    && Storage::disk('local')->exists($expert->consultancyApplication->profile_photo_path) => route('experts.portrait', $expert),
                default => null,
            },
        ]);

        $consultancyProfiles = $consultants->map(fn (Expert $expert) => [
            'name' => $expert->consultancyApplication?->name ?? $expert->name,
            'role' => $expert->designation,
            'area' => $expert->category?->name,
            'initials' => $expert->initials,
            'photo' => $portraitUrls->get($expert->id),
            'group' => __('site.home.consultancy_experts'),
            'url' => route('experts.show', $expert),
        ]);
        $innovationProfiles = $innovators->map(function (User $user) use ($nameKey, $consultantsByUser, $consultantsByName, $innovatorsByName, $innovatorIds, $portraitUrls) {
            $match = $consultantsByUser->get($user->id);
            $name = $nameKey($user->name);
            $candidates = $consultantsByName->get($name);
            if ($match === null && $innovatorsByName->get($name) === 1 && $candidates?->count() === 1) {
                $candidate = $candidates->first();
                if (! isset($innovatorIds[$candidate->consultancyApplication?->user_id])) {
                    $match = $candidate;
                }
            }

            return [
                'name' => $user->name,
                'role' => $user->innovatorMembership->designation
                    ?: __('site.home.innovator_'.$user->innovatorMembership->member_type),
                'area' => null,
                'initials' => Str::of($user->name)->squish()->explode(' ')->take(2)
                    ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))->implode(''),
                'photo' => $portraitUrls->get($match?->id),
                'group' => __('site.home.innovation_experts'),
                'url' => null,
            ];
        });

        return view('pages.home', [
            'showcaseProfiles' => $consultancyProfiles->zip($innovationProfiles)->collapse()->filter()->values(),
            'stats' => Stat::active()->orderBy('sort_order')->get(),
            'partners' => Partner::active()->orderBy('sort_order')->get(),
        ]);
    }

    public function about()
    {
        return view('pages.about', [
            'coreAreas' => CoreArea::active()->orderBy('sort_order')->get(),
            'stats' => Stat::active()->orderBy('sort_order')->get(),
            'partners' => Partner::active()->orderBy('sort_order')->get(),
            'experts' => Expert::with('category')->active()->where('type', 'expert')->where('is_featured', true)->orderBy('sort_order')->take(6)->get(),
        ]);
    }

    public function research()
    {
        return view('pages.research.wing');
    }

    public function researchLibrary(Request $request)
    {
        $metadata = config('research-wing.library_metadata');
        $sdgs = config('research-wing.library_sdgs');
        $records = collect(config('research-wing.publications'))->map(function (array $record, string $slug) use ($metadata) {
            [$department, $year, $status, $title, $authors, $abstract] = $record;
            [$type, $field, $goals] = $metadata[$slug] ?? ['Research', $department, []];

            return compact('department', 'year', 'status', 'title', 'authors', 'abstract', 'type', 'field', 'goals');
        });
        $options = [];
        foreach (['type', 'department', 'field', 'year', 'status'] as $facet) {
            $options[$facet] = $records->pluck($facet)->unique()->mapWithKeys(fn ($label) => [Str::slug((string) $label) => $label])->all();
        }
        foreach ($sdgs as $number => $label) {
            $options['sdg'][$number] = "SDG $number $label";
        }

        $params = $request->query();
        $search = is_string($params['q'] ?? null) ? trim($params['q']) : '';
        $filters = [];
        foreach ($options as $facet => $choices) {
            $value = $params[$facet] ?? ($facet === 'department' ? ($params['discipline'] ?? '') : '');
            $filters[$facet] = is_string($value) && array_key_exists($value, $choices) ? $value : '';
        }
        $active = array_filter($filters, fn ($value) => $value !== '');
        $matching = $records->filter(function (array $record) use ($active, $search) {
            foreach ($active as $facet => $value) {
                $matches = $facet === 'sdg'
                    ? in_array((int) $value, $record['goals'], true)
                    : Str::slug((string) $record[$facet]) === $value;
                if (! $matches) {
                    return false;
                }
            }

            return $search === '' || Str::contains(implode(' ', [$record['title'], $record['authors'], $record['abstract']]), $search, ignoreCase: true);
        });
        $pageSize = 6;
        $page = min(LengthAwarePaginator::resolveCurrentPage(), max(1, (int) ceil($matching->count() / $pageSize)));
        $records = new LengthAwarePaginator($matching->forPage($page, $pageSize), $matching->count(), $pageSize, $page, [
            'path' => route('research.library'),
            'query' => $active + ($search === '' ? [] : ['q' => $search]),
            'fragment' => 'records',
        ]);

        return view('pages.research.library', compact('records', 'options', 'search', 'filters', 'sdgs'));
    }

    public function researchPublication(string $record)
    {
        $publication = config('research-wing.publications')[$record] ?? null;
        abort_if($publication === null, 404);

        return view('pages.research.publication', compact('publication'));
    }

    public function researchFunding()
    {
        return view('pages.research.funding');
    }

    public function researchPolicies()
    {
        $policies = [];
        foreach (config('research-wing.expert_policies') as $slug => $title) {
            $policies[$slug] = $this->expertPolicy($slug);
        }

        return view('pages.research.policies', compact('policies'));
    }

    public function researchPolicy(string $policy)
    {
        if (array_key_exists($policy, config('research-wing.expert_policies'))) {
            return view('pages.research.expert-policy', ['policy' => $this->expertPolicy($policy)]);
        }

        $record = config('research-wing.policies')[$policy] ?? null;
        abort_if($record === null, 404);

        return view('pages.research.policy', ['record' => $record, 'slug' => $policy]);
    }

    private function expertPolicy(string $slug): array
    {
        return json_decode(file_get_contents(resource_path("data/research-policies/{$slug}.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    public function researchCall(string $call)
    {
        $record = config('research-wing.calls')[$call] ?? null;
        abort_if($record === null, 404);

        return view('pages.research.call', ['call' => $record]);
    }

    /**
     * The Research hub: what RICH is, and what it is being built to become.
     *
     * A vision page, not a research management system. Everything factual on it
     * comes from one of two places — the Research Wing's own framework document,
     * or a count taken from this database. Nothing is invented: where there is
     * nothing to count, the page says "coming soon" instead of showing a number.
     */
    public function researchOverview()
    {
        return view('pages.research', [
            'framework' => ResearchFramework::all(),
            'impact' => $this->researchImpact(),
        ]);
    }

    /** The full framework document, which the hub page links out to. */
    public function researchFramework()
    {
        return view('pages.research-framework', [
            'f' => ResearchFramework::all(),
        ]);
    }

    /**
     * What the site can honestly count today.
     *
     * A null means there is no source for that figure yet, and the page shows
     * it as "coming soon". A zero is a real answer and is shown as a zero.
     *
     * @return array<string, int|null>
     */
    protected function researchImpact(): array
    {
        $publications = Publication::query();

        return [
            'research_projects' => Project::public()->where('type', 'research')->count(),
            'publications' => Publication::count(),
            'conference_papers' => (clone $publications)->where('kind', 'conference')->count(),
            'external_grants' => (clone $publications)->where('kind', 'funded-project')->count(),
            'patents' => Project::public()->whereNotNull('patent_status')->where('patent_status', '!=', 'none')->count(),
            'industry' => Partner::count(),

            // No source for these yet; the page says so rather than guessing.
            'quartile' => null,
            'funding' => null,
            'international' => null,
            'student_researchers' => StudentTeam::count() ?: null,
        ];
    }

    public function contact()
    {
        return view('pages.contact');
    }

    public function labs()
    {
        return view('pages.labs', [
            'facilities' => Facility::active()->orderBy('sort_order')->get(),
        ]);
    }

    public function publications()
    {
        $publications = Publication::active()->orderByDesc('year')->orderBy('sort_order')->get()->groupBy('kind');

        return view('pages.publications', [
            'journals' => $publications['journal'] ?? collect(),
            'conferences' => $publications['conference'] ?? collect(),
            'other' => $publications['publication'] ?? collect(),
            'funded' => $publications['funded-project'] ?? collect(),
        ]);
    }

    public function patents()
    {
        $projects = Project::public()->with('innovationArea')
            ->where(fn ($q) => $q->where('patent_status', '!=', 'none')
                ->orWhere('commercialization_status', '!=', 'none'))
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->get();

        // Two shelves: what is being protected, and what is going to market.
        $groups = [
            [
                'key' => 'applications',
                'label' => __('site.patents.group_applications'),
                'icon' => 'document',
                'text' => __('site.patents.group_applications_text'),
                'items' => $projects->whereIn('patent_status', ['planned', 'filed', 'published', 'granted', 'copyright', 'design'])->values(),
            ],
            [
                'key' => 'commercialization',
                'label' => __('site.patents.group_commercialization'),
                'icon' => 'rocket',
                'text' => __('site.patents.group_commercialization_text'),
                'items' => $projects->whereIn('commercialization_status', ['exploring', 'licensing', 'incubating', 'startup', 'market'])->values(),
            ],
        ];

        return view('pages.patents', [
            'projects' => $projects,
            'groups' => collect($groups),
        ]);
    }

    public function industry()
    {
        // Partners only: the page is the record of who the hub works with.
        return view('pages.industry', [
            'partners' => Partner::active()->orderBy('sort_order')->get(),
        ]);
    }

    public function startup()
    {
        return view('pages.startup');
    }

    /** The consultancy request form: its own page, its own submissions. */
    public function requestConsultancy()
    {
        return view('pages.consultancy-request', [
            'categories' => ServiceCategory::active()->with('services')->orderBy('sort_order')->get(),
            'slots' => MeetingSlots::all(),
            'takenSlots' => MeetingSlots::taken(),
        ]);
    }
}
