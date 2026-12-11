<?php

namespace App\Http\Controllers;

use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\AffiliateProgrammeField;
use App\Models\ConsultancyApplication as Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Earn with us, as a consultant runs it from the expert dashboard: the
 * programmes they own, each with its own lead form, and the leads partners
 * send to them.
 *
 * A programme starts as a draft and goes to staff for review; staff put it
 * live. Confirming a lead records its confirmation date and pays the reward
 * into the partner's wallet, so it is final.
 */
class ConsultantAffiliateController extends Controller
{
    public function index(Request $request)
    {
        $application = $this->application($request);

        return view('consultancy.affiliate-programmes', [
            'application' => $application,
            'programmes' => $this->programmes($request)
                ->withCount(['leads', 'leads as waiting_count' => fn ($q) => $q->whereIn('status', [AffiliateLead::PENDING, AffiliateLead::REVIEW])])
                ->latest('updated_at')->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('consultancy.affiliate-programme-form', [
            'application' => $this->application($request),
            'programme' => new AffiliateProgramme(['category' => 'consultancy']),
        ]);
    }

    public function store(Request $request)
    {
        $this->application($request);
        $data = $this->validated($request);

        $programme = DB::transaction(function () use ($request, $data) {
            $programme = AffiliateProgramme::create($this->programmeValues($request, $data) + [
                'owner_id' => $request->user()->id,
                'status' => AffiliateProgramme::DRAFT,
                'position' => (int) AffiliateProgramme::max('position') + 1,
            ]);
            $programme->syncFields($data['questions'] ?? []);

            return $programme;
        });

        return $this->afterSave($request, $programme);
    }

    public function edit(Request $request, AffiliateProgramme $programme)
    {
        $this->ownedProgramme($request, $programme);

        return view('consultancy.affiliate-programme-form', [
            'application' => $this->application($request),
            'programme' => $programme->load('fields'),
        ]);
    }

    public function update(Request $request, AffiliateProgramme $programme)
    {
        $this->ownedProgramme($request, $programme);
        abort_unless($programme->isEditable(), 403);
        $data = $this->validated($request, $programme);

        DB::transaction(function () use ($request, $data, $programme) {
            $old = $programme->getRawOriginal('thumbnail');
            $programme->update($this->programmeValues($request, $data));
            $programme->syncFields($data['questions'] ?? []);
            if ($old !== $programme->thumbnail && $old && ! str_starts_with($old, 'media/')) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($old));
            }
        });

        return $this->afterSave($request, $programme);
    }

    /** Draft → waiting for review. */
    public function submit(Request $request, AffiliateProgramme $programme)
    {
        $this->ownedProgramme($request, $programme);
        abort_unless($programme->status === AffiliateProgramme::DRAFT, 409);
        $this->send($programme);

        return redirect()->route('expert.affiliate.programmes.index')->with('status', __('affiliate_manage.programme.sent'));
    }

    /** Stops new partners and leads; history stays. */
    public function close(Request $request, AffiliateProgramme $programme)
    {
        $this->ownedProgramme($request, $programme);
        abort_unless($programme->status === AffiliateProgramme::LIVE, 409);
        $programme->update(['status' => AffiliateProgramme::CLOSED]);

        return redirect()->route('expert.affiliate.programmes.index')->with('status', __('affiliate_manage.programme.closed'));
    }

    public function leads(Request $request)
    {
        $application = $this->application($request);
        $programmes = $this->programmes($request)->ordered()->get();
        $status = in_array($request->query('status'), AffiliateLead::STATUSES, true) ? $request->query('status') : null;
        $only = $programmes->firstWhere('slug', $request->query('programme'));
        $leads = AffiliateLead::query()
            ->whereIn('programme', $only ? [$only->slug] : $programmes->pluck('slug'))
            ->with(['programmeRecord', 'affiliate.user']);

        return view('consultancy.affiliate-leads', [
            'application' => $application,
            'programmes' => $programmes,
            'counts' => (clone $leads)->reorder()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'leads' => $leads->when($status, fn ($q) => $q->where('status', $status))->latest()->paginate(20)->withQueryString(),
            'status' => $status,
            'only' => $only,
        ]);
    }

    public function lead(Request $request, AffiliateLead $lead)
    {
        $this->ownedLead($request, $lead);

        return view('consultancy.affiliate-lead', [
            'application' => $this->application($request),
            'lead' => $lead->load('programmeRecord', 'affiliate.user'),
        ]);
    }

    public function review(Request $request, AffiliateLead $lead)
    {
        $this->openLead($request, $lead);
        abort_unless($lead->status === AffiliateLead::PENDING, 409);
        $lead->update(['status' => AffiliateLead::REVIEW]);

        return back()->with('status', __('affiliate_manage.lead.reviewing'));
    }

    /** Records the confirmation date and pays the reward into the partner's wallet. */
    public function confirm(Request $request, AffiliateLead $lead)
    {
        $this->openLead($request, $lead);
        $programme = $lead->programmeRecord;
        $fixed = $programme->reward_minor;

        $data = $request->validateWithBag('confirm', [
            'confirmed_on' => ['required', 'date', 'before_or_equal:'.now()->addYear()->toDateString()],
            'reward' => $fixed === null ? ['required', 'numeric', 'min:1', 'max:10000000'] : ['exclude'],
        ], [], ['confirmed_on' => $programme->confirmLabel(), 'reward' => __('affiliate_manage.lead.reward')]);

        DB::transaction(function () use ($lead, $data, $fixed) {
            $locked = AffiliateLead::lockForUpdate()->findOrFail($lead->id);
            if (! in_array($locked->status, [AffiliateLead::PENDING, AffiliateLead::REVIEW], true)) {
                throw ValidationException::withMessages(['confirmed_on' => __('affiliate_manage.lead.already')])->errorBag('confirm');
            }
            $locked->update([
                'status' => AffiliateLead::PAID,
                'confirmed_on' => $data['confirmed_on'],
                'reward_minor' => $fixed ?? (int) round($data['reward'] * 100),
                'reason' => null,
            ]);
        });

        return redirect()->route('expert.affiliate.leads.show', $lead)->with('status', __('affiliate_manage.lead.confirmed'));
    }

    public function reject(Request $request, AffiliateLead $lead)
    {
        $this->openLead($request, $lead);
        $data = $request->validateWithBag('reject', ['reason' => ['required', 'string', 'max:255']]);
        $lead->update(['status' => AffiliateLead::NOT_CONFIRMED, 'reason' => $data['reason']]);

        return redirect()->route('expert.affiliate.leads.show', $lead)->with('status', __('affiliate_manage.lead.rejected'));
    }

    private function validated(Request $request, ?AffiliateProgramme $programme = null): array
    {
        $line = ['nullable', 'string', 'max:3000'];

        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'title_bn' => ['nullable', 'string', 'max:150'],
            'short_title' => ['nullable', 'string', 'max:60'],
            'short_title_bn' => ['nullable', 'string', 'max:60'],
            'summary' => ['required', 'string', 'max:255'],
            'summary_bn' => ['nullable', 'string', 'max:255'],
            'category' => ['required', Rule::in(AffiliateProgramme::CATEGORIES)],
            'description' => ['nullable', 'string', 'max:5000'],
            'description_bn' => ['nullable', 'string', 'max:5000'],
            'instructions' => $line, 'instructions_bn' => $line,
            'incentive' => $line, 'incentive_bn' => $line,
            'eligibility' => ['nullable', 'string', 'max:2000'],
            'eligibility_bn' => ['nullable', 'string', 'max:2000'],
            'conduct' => ['nullable', 'string', 'max:2000'],
            'conduct_bn' => ['nullable', 'string', 'max:2000'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:min_width=600,min_height=300'],
            'video_url' => ['nullable', 'url:https', 'max:255'],
            'reward' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'confirm_label' => ['required', 'string', 'max:60'],
            'confirm_label_bn' => ['nullable', 'string', 'max:60'],
            'questions' => ['nullable', 'array', 'max:30'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.remove' => ['nullable'],
            'questions.*.type' => ['exclude_if:questions.*.remove,1', 'required', Rule::in(AffiliateProgrammeField::TYPES)],
            'questions.*.label' => ['exclude_if:questions.*.remove,1', 'nullable', 'string', 'max:120', 'required_with:questions.*.id'],
            'questions.*.label_bn' => ['exclude_if:questions.*.remove,1', 'nullable', 'string', 'max:120'],
            'questions.*.help' => ['exclude_if:questions.*.remove,1', 'nullable', 'string', 'max:255'],
            'questions.*.help_bn' => ['exclude_if:questions.*.remove,1', 'nullable', 'string', 'max:255'],
            'questions.*.required' => ['nullable'],
        ], [], [
            'questions.*.label' => __('affiliate_manage.form.question'),
            'questions.*.type' => __('affiliate_manage.form.type'),
        ]);
    }

    /** The programme's columns from the validated form; one line per step or incentive. */
    private function programmeValues(Request $request, array $data): array
    {
        $lines = fn (?string $text) => ($list = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text))))) ? $list : null;

        $values = collect($data)->only([
            'title', 'title_bn', 'short_title', 'short_title_bn', 'summary', 'summary_bn', 'category',
            'description', 'description_bn', 'eligibility', 'eligibility_bn', 'conduct', 'conduct_bn',
            'video_url', 'confirm_label', 'confirm_label_bn',
        ])->all() + [
            'instructions' => $lines($data['instructions'] ?? null),
            'instructions_bn' => $lines($data['instructions_bn'] ?? null),
            'incentive' => $lines($data['incentive'] ?? null),
            'incentive_bn' => $lines($data['incentive_bn'] ?? null),
            'reward_minor' => blank($data['reward'] ?? null) ? null : (int) round($data['reward'] * 100),
        ];

        if ($request->hasFile('thumbnail')) {
            $values['thumbnail'] = $request->file('thumbnail')->store('affiliate/programmes', 'public');
        }

        return $values;
    }

    private function afterSave(Request $request, AffiliateProgramme $programme)
    {
        if ($request->input('intent') === 'submit' && $programme->status === AffiliateProgramme::DRAFT) {
            $this->send($programme);

            return redirect()->route('expert.affiliate.programmes.index')->with('status', __('affiliate_manage.programme.sent'));
        }

        return redirect()->route('expert.affiliate.programmes.edit', $programme)->with('status', __('affiliate_manage.programme.saved'));
    }

    private function send(AffiliateProgramme $programme): void
    {
        $programme->update(['status' => AffiliateProgramme::PENDING, 'submitted_at' => now(), 'review_note' => null]);
    }

    private function application(Request $request): Application
    {
        return Application::where('user_id', $request->user()->id)->where('status', Application::APPROVED)->firstOrFail();
    }

    private function programmes(Request $request)
    {
        return AffiliateProgramme::where('owner_id', $request->user()->id);
    }

    private function ownedProgramme(Request $request, AffiliateProgramme $programme): void
    {
        $this->application($request);
        abort_unless($programme->owner_id === $request->user()->id, 404);
    }

    private function ownedLead(Request $request, AffiliateLead $lead): void
    {
        $this->application($request);
        abort_unless($lead->programmeRecord?->owner_id === $request->user()->id, 404);
    }

    /** A lead of theirs that has not been decided yet. */
    private function openLead(Request $request, AffiliateLead $lead): void
    {
        $this->ownedLead($request, $lead);
        abort_unless(in_array($lead->status, [AffiliateLead::PENDING, AffiliateLead::REVIEW], true), 409);
    }
}
